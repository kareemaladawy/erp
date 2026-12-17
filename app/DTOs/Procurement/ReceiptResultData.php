<?php

declare(strict_types=1);

namespace App\DTOs\Procurement;

use App\DTOs\Inventory\StockMovementData;
use App\Enums\PurchaseOrderStatus;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use JsonSerializable;

/**
 * Result of a goods receipt (contracts/procurement.md): the updated line,
 * the order's recalculated status and the stock movement that put the
 * goods into the destination warehouse.
 */
final readonly class ReceiptResultData implements JsonSerializable
{
    public function __construct(
        public PurchaseOrderLineData $line,
        public int $purchaseOrderId,
        public PurchaseOrderStatus $purchaseOrderStatus,
        public StockMovementData $stockMovement,
    ) {}

    public static function fromModels(PurchaseOrder $order, PurchaseOrderLine $line, StockMovementData $stockMovement): self
    {
        return new self(PurchaseOrderLineData::fromModel($line), $order->id, $order->status, $stockMovement);
    }

    /**
     * @return array{line: PurchaseOrderLineData, purchase_order: array{id: int, status: string}, stock_movement: StockMovementData}
     */
    public function jsonSerialize(): array
    {
        return [
            'line' => $this->line,
            'purchase_order' => ['id' => $this->purchaseOrderId, 'status' => $this->purchaseOrderStatus->value],
            'stock_movement' => $this->stockMovement,
        ];
    }
}
