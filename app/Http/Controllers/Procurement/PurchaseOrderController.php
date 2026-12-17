<?php

declare(strict_types=1);

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\StorePurchaseOrderRequest;
use App\Http\Requests\Procurement\StoreReceiptRequest;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Services\Procurement\ProcurementService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PurchaseOrderController extends Controller
{
    public function __construct(private readonly ProcurementService $procurement) {}

    /**
     * POST /api/v1/purchase-orders (contracts/procurement.md) — FR-022.
     */
    public function store(StorePurchaseOrderRequest $request): JsonResponse
    {
        return new JsonResponse($this->procurement->createPurchaseOrder($request->toData()), Response::HTTP_CREATED);
    }

    /**
     * GET /api/v1/purchase-orders/{id} (contracts/procurement.md).
     */
    public function show(PurchaseOrder $purchaseOrder): JsonResponse
    {
        return new JsonResponse($this->procurement->getPurchaseOrder($purchaseOrder), Response::HTTP_OK);
    }

    /**
     * POST /api/v1/purchase-orders/{id}/lines/{lineId}/receipts — FR-023, FR-024.
     * The line is guaranteed to belong to the order by EnsureOwnership.
     */
    public function storeReceipt(StoreReceiptRequest $request, PurchaseOrder $purchaseOrder, PurchaseOrderLine $line): JsonResponse
    {
        return new JsonResponse(
            $this->procurement->recordReceipt($purchaseOrder, $line, $request->toData()),
            Response::HTTP_CREATED,
        );
    }
}
