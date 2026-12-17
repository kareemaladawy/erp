<?php

declare(strict_types=1);

use App\Enums\InvoiceStatus;
use App\Enums\PurchaseOrderStatus;

test('invoice status is derived from the outstanding amount', function (int $outstanding, InvoiceStatus $expected): void {
    expect(InvoiceStatus::fromAmounts($outstanding, 1000))->toBe($expected);
})->with([
    'untouched' => [1000, InvoiceStatus::Outstanding],
    'partially paid' => [1, InvoiceStatus::PartiallyPaid],
    'fully paid' => [0, InvoiceStatus::Paid],
]);

test('purchase order status is derived from line receipt counts', function (int $total, int $full, int $started, PurchaseOrderStatus $expected): void {
    expect(PurchaseOrderStatus::fromLineCounts($total, $full, $started))->toBe($expected);
})->with([
    'nothing received' => [2, 0, 0, PurchaseOrderStatus::Open],
    'one line started' => [2, 0, 1, PurchaseOrderStatus::PartiallyReceived],
    'one of two complete' => [2, 1, 1, PurchaseOrderStatus::PartiallyReceived],
    'all complete' => [2, 2, 2, PurchaseOrderStatus::Closed],
]);
