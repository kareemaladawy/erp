<?php

declare(strict_types=1);

use App\DTOs\Finance\IssueInvoiceData;
use App\DTOs\Finance\RecordPaymentData;
use App\Enums\InvoiceDirection;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Finance\LedgerEntryRepository;
use App\Services\Finance\FinanceService;

test('after any sequence of transactions, total debits equal total credits across all ledger entries', function (): void {
    actAsTenantMember(Tenant::factory()->create(), User::factory()->create());

    $service = app(FinanceService::class);

    $invoice = $service->issueInvoice(new IssueInvoiceData(InvoiceDirection::Receivable, 'Customer A', 100000));
    $service->recordPayment(Invoice::findOrFail($invoice->id), new RecordPaymentData(40000));

    $bill = $service->issueInvoice(new IssueInvoiceData(InvoiceDirection::Payable, 'Supplier B', 25000));
    $service->recordPayment(Invoice::findOrFail($bill->id), new RecordPaymentData(25000));

    expect(app(LedgerEntryRepository::class)->sumForTenant())->toBe(0);
});
