<?php

declare(strict_types=1);

namespace App\DTOs\Procurement;

use App\Enums\PurchaseOrderStatus;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use JsonSerializable;

final readonly class PurchaseOrderData implements JsonSerializable
{
    /**
     * @param  list<PurchaseOrderLineData>  $lines
     */
    public function __construct(
        public int $id,
        public int $supplierId,
        public PurchaseOrderStatus $status,
        public int $totalAmountMinorUnits,
        public array $lines,
    ) {}

    /**
     * Expects the `lines` relation to be eager loaded.
     */
    public static function fromModel(PurchaseOrder $order): self
    {
        return new self(
            id: $order->id,
            supplierId: $order->supplier_id,
            status: $order->status,
            totalAmountMinorUnits: $order->total_amount_minor_units,
            lines: array_values($order->lines->map(
                static fn (PurchaseOrderLine $line): PurchaseOrderLineData => PurchaseOrderLineData::fromModel($line),
            )->all()),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'supplier_id' => $this->supplierId,
            'status' => $this->status->value,
            'total_amount_minor_units' => $this->totalAmountMinorUnits,
            'lines' => $this->lines,
        ];
    }
}
