<?php

declare(strict_types=1);

namespace App\Repositories\Procurement;

use App\DTOs\Procurement\CreatePurchaseOrderData;
use App\DTOs\Procurement\LineReceiptSummaryData;
use App\DTOs\Procurement\PurchaseOrderLineInputData;
use App\Enums\PurchaseOrderStatus;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;

class PurchaseOrderRepository
{
    /**
     * Inserts the order and all its lines (one bulk insert for lines).
     */
    public function create(int $tenantId, int $createdByUserId, CreatePurchaseOrderData $data): PurchaseOrder
    {
        $order = PurchaseOrder::query()->create([
            'tenant_id' => $tenantId,
            'supplier_id' => $data->supplierId,
            'status' => PurchaseOrderStatus::Open,
            'total_amount_minor_units' => $data->totalAmountMinorUnits(),
            'created_by_user_id' => $createdByUserId,
        ]);

        $now = now();

        PurchaseOrderLine::query()->insert(array_map(static fn (PurchaseOrderLineInputData $line): array => [
            'tenant_id' => $tenantId,
            'purchase_order_id' => $order->id,
            'stock_item_id' => $line->stockItemId,
            'ordered_quantity' => $line->orderedQuantity,
            'received_quantity' => 0,
            'destination_warehouse_id' => $line->destinationWarehouseId,
            'unit_price_minor_units' => $line->unitPriceMinorUnits,
            'created_at' => $now,
            'updated_at' => $now,
        ], $data->lines));

        return $order;
    }

    public function withLines(PurchaseOrder $order): PurchaseOrder
    {
        return $order->load(['lines' => fn ($query) => $query->orderBy('id')]);
    }

    public function findForUpdate(int $id): ?PurchaseOrder
    {
        return PurchaseOrder::query()->lockForUpdate()->find($id);
    }

    public function findLineForUpdate(int $lineId): ?PurchaseOrderLine
    {
        return PurchaseOrderLine::query()->lockForUpdate()->find($lineId);
    }

    public function addReceivedQuantity(PurchaseOrderLine $line, int $quantity): PurchaseOrderLine
    {
        $line->update(['received_quantity' => $line->received_quantity + $quantity]);

        return $line;
    }

    public function receiptSummary(int $purchaseOrderId): LineReceiptSummaryData
    {
        $row = PurchaseOrderLine::query()
            ->selectRaw(
                'COUNT(*) AS total_lines, '
                .'SUM(CASE WHEN received_quantity >= ordered_quantity THEN 1 ELSE 0 END) AS fully_received_lines, '
                .'SUM(CASE WHEN received_quantity > 0 THEN 1 ELSE 0 END) AS started_lines'
            )
            ->where('purchase_order_id', $purchaseOrderId)
            ->toBase()
            ->first();

        return new LineReceiptSummaryData(
            totalLines: (int) ($row->total_lines ?? 0),
            fullyReceivedLines: (int) ($row->fully_received_lines ?? 0),
            startedLines: (int) ($row->started_lines ?? 0),
        );
    }

    public function updateStatus(PurchaseOrder $order, PurchaseOrderStatus $status): PurchaseOrder
    {
        if ($order->status !== $status) {
            $order->update(['status' => $status]);
        }

        return $order;
    }
}
