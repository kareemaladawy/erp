<?php

declare(strict_types=1);

use App\DTOs\Finance\LedgerLegData;
use App\DTOs\Finance\RecordPaymentData;
use App\Enums\InvoiceDirection;
use App\Enums\InvoiceStatus;
use App\Enums\SystemAccount;
use App\Exceptions\OverpaymentException;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Finance\AccountRepository;
use App\Repositories\Finance\InvoiceRepository;
use App\Repositories\Finance\LedgerEntryRepository;
use App\Repositories\Finance\PaymentRepository;
use App\Services\Finance\FinanceService;

use function Pest\Laravel\mock;

beforeEach(function (): void {
    actAsTenantMember(Tenant::factory()->create(), User::factory()->create());
});

function lockedInvoice(int $outstanding, int $total = 1000): Invoice
{
    return (new Invoice)->forceFill([
        'id' => 7,
        'direction' => InvoiceDirection::Receivable,
        'counterparty_name' => 'Big Customer Inc',
        'status' => InvoiceStatus::Outstanding,
        'total_amount_minor_units' => $total,
        'outstanding_amount_minor_units' => $outstanding,
    ]);
}

test('a payment above the locked outstanding balance is rejected and nothing is written', function (): void {
    mock(InvoiceRepository::class)->shouldReceive('findForUpdate')->with(7)->andReturn(lockedInvoice(300));
    mock(PaymentRepository::class)->shouldNotReceive('create');
    mock(LedgerEntryRepository::class)->shouldNotReceive('insertMany');

    expect(fn () => app(FinanceService::class)->recordPayment(lockedInvoice(1000), new RecordPaymentData(301)))
        ->toThrow(fn (OverpaymentException $e) => expect($e->outstandingAmountMinorUnits)->toBe(300));
});

test('a partial payment marks the invoice partially paid and posts a balanced cash/receivable entry', function (): void {
    $invoice = lockedInvoice(1000);
    mock(InvoiceRepository::class, function ($mock) use ($invoice): void {
        $mock->shouldReceive('findForUpdate')->andReturn($invoice);
        $mock->shouldReceive('applyPayment')->once()->with($invoice, 600, InvoiceStatus::PartiallyPaid)->andReturn($invoice);
    });
    mock(PaymentRepository::class)->shouldReceive('create')->andReturn((new Payment)->forceFill(['id' => 3, 'amount_minor_units' => 400]));
    mock(AccountRepository::class)->shouldReceive('findOrCreateSystemAccount')->andReturnUsing(
        fn (int $tenantId, SystemAccount $account): Account => (new Account)->forceFill(['id' => $account === SystemAccount::Cash ? 1 : 2]),
    );
    mock(LedgerEntryRepository::class)->shouldReceive('insertMany')->once()->withArgs(
        fn (int $tenantId, array $legs): bool => array_map(fn (LedgerLegData $leg): array => [$leg->accountId, $leg->amountMinorUnits], $legs) === [[1, 400], [2, -400]],
    );

    $payment = app(FinanceService::class)->recordPayment($invoice, new RecordPaymentData(400));

    expect($payment->amountMinorUnits)->toBe(400);
});
