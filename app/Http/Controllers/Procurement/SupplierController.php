<?php

declare(strict_types=1);

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\StoreSupplierRequest;
use App\Models\Supplier;
use App\Services\Procurement\ProcurementService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class SupplierController extends Controller
{
    public function __construct(private readonly ProcurementService $procurement) {}

    /**
     * POST /api/v1/suppliers (contracts/procurement.md).
     */
    public function store(StoreSupplierRequest $request): JsonResponse
    {
        return new JsonResponse($this->procurement->createSupplier($request->toData()), Response::HTTP_CREATED);
    }

    /**
     * DELETE /api/v1/suppliers/{id} — deactivates, keeping PO history.
     */
    public function destroy(Supplier $supplier): JsonResponse
    {
        return new JsonResponse($this->procurement->deactivateSupplier($supplier), Response::HTTP_OK);
    }
}
