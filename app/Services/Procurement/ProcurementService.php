<?php

declare(strict_types=1);

namespace App\Services\Procurement;

use App\DTOs\Inventory\RecordStockMovementData;
use App\DTOs\Procurement\CreatePurchaseOrderData;
use App\DTOs\Procurement\CreateSupplierData;
use App\DTOs\Procurement\PurchaseOrderData;
use App\DTOs\Procurement\ReceiptResultData;
use App\DTOs\Procurement\RecordReceiptData;
use App\DTOs\Procurement\SupplierData;
use App\Enums\PurchaseOrderStatus;
use App\Enums\StockMovementType;
use App\Exceptions\OverReceiptException;
use App\Exceptions\ResourceNotFoundException;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Supplier;
use App\Repositories\Procurement\PurchaseOrderRepository;
use App\Repositories\Procurement\SupplierRepository;
use App\Services\Inventory\InventoryService;
use App\Support\CurrentTenant;
use App\Support\CurrentUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Stock effects of receipts go through InventoryService (service-to-service),
 * never through inventory repositories directly.
 */
class ProcurementService
{
    public function __construct(
        private readonly SupplierRepository $suppliers,
        private readonly PurchaseOrderRepository $purchaseOrders,
        private readonly InventoryService $inventory,
        private readonly CurrentTenant $currentTenant,
        private readonly CurrentUser $currentUser,
    ) {}

    public function createSupplier(CreateSupplierData $data): SupplierData
    {
        return SupplierData::fromModel($this->suppliers->create($this->currentTenant->id(), $data));
    }

    public function deactivateSupplier(Supplier $supplier): SupplierData
    {
        return SupplierData::fromModel($this->suppliers->deactivate($supplier));
    }

    /**
     * FR-022: the order and all its lines are created atomically.
     */
    public function createPurchaseOrder(CreatePurchaseOrderData $data): PurchaseOrderData
    {
        $order = DB::transaction(fn (): PurchaseOrder => $this->purchaseOrders->create(
            $this->currentTenant->id(),
            $this->currentUser->id(),
            $data,
        ));

        Log::info('procurement.purchase_order.created', ['purchase_order_id' => $order->id, 'lines' => count($data->lines)]);

        return PurchaseOrderData::fromModel($this->purchaseOrders->withLines($order));
    }

    public function getPurchaseOrder(PurchaseOrder $order): PurchaseOrderData
    {
        return PurchaseOrderData::fromModel($this->purchaseOrders->withLines($order));
    }

    /**
     * FR-023/FR-024: the receipt, its stock movement and the order status
     * change commit together. The order row is locked before the line so
     * concurrent receipts on different lines of one order cannot compute
     * the status from a stale snapshot (and lock order is consistent).
     *
     * @throws OverReceiptException
     */
    public function recordReceipt(PurchaseOrder $order, PurchaseOrderLine $line, RecordReceiptData $data): ReceiptResultData
    {
        [$order, $line, $movement] = DB::transaction(function () use ($order, $line, $data): array {
            $order = $this->purchaseOrders->findForUpdate($order->id) ?? throw new ResourceNotFoundException;
            $line = $this->purchaseOrders->findLineForUpdate($line->id) ?? throw new ResourceNotFoundException;

            if ($data->quantity > $line->remainingQuantity()) {
                throw new OverReceiptException($line->remainingQuantity());
            }

            $movement = $this->inventory->recordMovement(new RecordStockMovementData(
                type: StockMovementType::Receipt,
                stockItemId: $line->stock_item_id,
                quantity: $data->quantity,
                fromWarehouseId: null,
                toWarehouseId: $line->destination_warehouse_id,
                sourceReference: "PO-{$order->id} line {$line->id}",
            ));

            $line = $this->purchaseOrders->addReceivedQuantity($line, $data->quantity);

            $summary = $this->purchaseOrders->receiptSummary($order->id);
            $order = $this->purchaseOrders->updateStatus($order, PurchaseOrderStatus::fromLineCounts(
                $summary->totalLines,
                $summary->fullyReceivedLines,
                $summary->startedLines,
            ));

            return [$order, $line, $movement];
        });

        Log::info('procurement.receipt.recorded', ['purchase_order_line_id' => $line->id, 'quantity' => $data->quantity]);

        return ReceiptResultData::fromModels($order, $line, $movement);
    }
}
