<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\DTOs\Finance\AccountData;
use App\DTOs\Finance\CreateAccountData;
use App\DTOs\Finance\InvoiceData;
use App\DTOs\Finance\IssueInvoiceData;
use App\DTOs\Finance\LedgerLegData;
use App\DTOs\Finance\PaymentData;
use App\DTOs\Finance\RecordPaymentData;
use App\Enums\CacheNamespace;
use App\Enums\InvoiceDirection;
use App\Enums\InvoiceStatus;
use App\Enums\SystemAccount;
use App\Exceptions\OverpaymentException;
use App\Exceptions\ResourceNotFoundException;
use App\Models\Account;
use App\Models\Invoice;
use App\Repositories\Finance\AccountRepository;
use App\Repositories\Finance\InvoiceRepository;
use App\Repositories\Finance\LedgerEntryRepository;
use App\Repositories\Finance\PaymentRepository;
use App\Services\Cache\TenantCache;
use App\Support\CurrentTenant;
use App\Support\CurrentUser;
use App\Support\Duration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use LogicException;

/**
 * Posts every invoice/bill/payment as a balanced set of ledger entries
 * (data-model.md § LedgerEntry), so total debits always equal total
 * credits (FR-017, SC-004). Account balances are never stored: they are
 * the sum of an account's ledger entries, cached per tenant and
 * invalidated whenever a posting commits.
 */
class FinanceService
{
    private const int BALANCE_CACHE_TTL_MINUTES = 5;

    public function __construct(
        private readonly AccountRepository $accounts,
        private readonly LedgerEntryRepository $ledger,
        private readonly InvoiceRepository $invoices,
        private readonly PaymentRepository $payments,
        private readonly TenantCache $cache,
        private readonly CurrentTenant $currentTenant,
        private readonly CurrentUser $currentUser,
    ) {}

    public function createAccount(CreateAccountData $data): AccountData
    {
        return AccountData::fromModel($this->accounts->create($this->currentTenant->id(), $data), balanceMinorUnits: 0);
    }

    public function getAccount(Account $account): AccountData
    {
        return $this->cache->remember(
            CacheNamespace::Accounts,
            "account:{$account->id}",
            Duration::minutes(self::BALANCE_CACHE_TTL_MINUTES),
            fn (): AccountData => AccountData::fromModel($account, $this->ledger->balanceOf($account->id)),
        );
    }

    /**
     * FR-019: deactivates rather than deletes, keeping ledger history.
     */
    public function deactivateAccount(Account $account): AccountData
    {
        $account = $this->accounts->deactivate($account);
        $this->cache->invalidate(CacheNamespace::Accounts);

        return AccountData::fromModel($account, $this->ledger->balanceOf($account->id));
    }

    public function getInvoice(Invoice $invoice): InvoiceData
    {
        return InvoiceData::fromModel($invoice);
    }

    /**
     * FR-015/FR-017: the invoice and its balanced ledger posting commit
     * together or not at all.
     */
    public function issueInvoice(IssueInvoiceData $data): InvoiceData
    {
        $invoice = DB::transaction(function () use ($data): Invoice {
            $invoice = $this->invoices->create($this->currentTenant->id(), $data);

            [$debit, $credit] = $data->direction === InvoiceDirection::Receivable
                ? [SystemAccount::AccountsReceivable, SystemAccount::SalesRevenue]
                : [SystemAccount::OperatingExpense, SystemAccount::AccountsPayable];

            $this->postBalanced($debit, $credit, $data->totalAmountMinorUnits, $invoice);

            return $invoice;
        });

        Log::info('finance.invoice.issued', ['invoice_id' => $invoice->id, 'direction' => $data->direction->value]);

        return InvoiceData::fromModel($invoice);
    }

    /**
     * FR-016: re-reads the invoice under a row lock so concurrent payments
     * cannot both pass the overpayment check against a stale balance.
     *
     * @throws OverpaymentException
     */
    public function recordPayment(Invoice $invoice, RecordPaymentData $data): PaymentData
    {
        [$payment, $invoice] = DB::transaction(function () use ($invoice, $data): array {
            $invoice = $this->invoices->findForUpdate($invoice->id) ?? throw new ResourceNotFoundException;

            if ($data->amountMinorUnits > $invoice->outstanding_amount_minor_units) {
                throw new OverpaymentException($invoice->outstanding_amount_minor_units);
            }

            $payment = $this->payments->create(
                $this->currentTenant->id(),
                $invoice->id,
                $data->amountMinorUnits,
                $this->currentUser->id(),
            );

            $outstanding = $invoice->outstanding_amount_minor_units - $data->amountMinorUnits;
            $invoice = $this->invoices->applyPayment(
                $invoice,
                $outstanding,
                InvoiceStatus::fromAmounts($outstanding, $invoice->total_amount_minor_units),
            );

            [$debit, $credit] = $invoice->direction === InvoiceDirection::Receivable
                ? [SystemAccount::Cash, SystemAccount::AccountsReceivable]
                : [SystemAccount::AccountsPayable, SystemAccount::Cash];

            $this->postBalanced($debit, $credit, $data->amountMinorUnits, $payment);

            return [$payment, $invoice];
        });

        Log::info('finance.payment.recorded', ['payment_id' => $payment->id, 'invoice_id' => $invoice->id]);

        return PaymentData::fromModels($payment, $invoice);
    }

    /**
     * Debits one system account and credits another by the same amount,
     * in one insert, and invalidates cached balances after commit.
     */
    private function postBalanced(SystemAccount $debit, SystemAccount $credit, int $amountMinorUnits, Model $reference): void
    {
        $tenantId = $this->currentTenant->id();

        $legs = [
            new LedgerLegData($this->accounts->findOrCreateSystemAccount($tenantId, $debit)->id, $amountMinorUnits, $reference),
            new LedgerLegData($this->accounts->findOrCreateSystemAccount($tenantId, $credit)->id, -$amountMinorUnits, $reference),
        ];

        if (array_sum(array_map(static fn (LedgerLegData $leg): int => $leg->amountMinorUnits, $legs)) !== 0) {
            throw new LogicException('Ledger posting is not balanced.');
        }

        $this->ledger->insertMany($tenantId, $legs);
        $this->cache->invalidate(CacheNamespace::Accounts);
    }
}
