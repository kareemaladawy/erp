<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\StoreInvoiceRequest;
use App\Http\Requests\Finance\StorePaymentRequest;
use App\Models\Invoice;
use App\Services\Finance\FinanceService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function __construct(private readonly FinanceService $finance) {}

    /**
     * POST /api/v1/invoices (contracts/finance.md) — FR-015, FR-017.
     */
    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        return new JsonResponse($this->finance->issueInvoice($request->toData()), Response::HTTP_CREATED);
    }

    /**
     * GET /api/v1/invoices/{id} (contracts/finance.md) — FR-018.
     */
    public function show(Invoice $invoice): JsonResponse
    {
        return new JsonResponse($this->finance->getInvoice($invoice), Response::HTTP_OK);
    }

    /**
     * POST /api/v1/invoices/{id}/payments (contracts/finance.md) — FR-016.
     */
    public function storePayment(StorePaymentRequest $request, Invoice $invoice): JsonResponse
    {
        return new JsonResponse($this->finance->recordPayment($invoice, $request->toData()), Response::HTTP_CREATED);
    }
}
