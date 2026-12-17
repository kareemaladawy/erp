<?php

declare(strict_types=1);

use App\Enums\Ability;
use App\Enums\RateLimiterName;
use App\Http\Controllers\Finance\AccountController;
use App\Http\Controllers\Finance\InvoiceController;
use App\Http\Controllers\Inventory\StockItemController;
use App\Http\Controllers\Inventory\StockMovementController;
use App\Http\Controllers\Inventory\WarehouseController;
use App\Http\Controllers\Procurement\PurchaseOrderController;
use App\Http\Controllers\Procurement\SupplierController;
use App\Http\Controllers\Tenancy\MembershipController;
use App\Http\Middleware\EnsureIdempotency;
use App\Http\Middleware\EnsureOwnership;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\StockItem;
use App\Models\Supplier;
use App\Models\TenantMembership;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Route;

// Every route here runs behind auth:sanctum + ResolveTenant +
// EnsureOwnership (routes/api.php). Access control is declared per route
// with `can` (policy) middleware — controllers and services never
// authorize. Money/stock writes are idempotent and rate limited.
$sensitiveWrite = [EnsureIdempotency::class, 'throttle:'.RateLimiterName::SensitiveWrite->value];

// Contract: tenancy.md
Route::get('/memberships', [MembershipController::class, 'index'])->can(Ability::ViewAny->value, TenantMembership::class);
Route::post('/memberships', [MembershipController::class, 'store'])->can(Ability::Invite->value, TenantMembership::class);
Route::patch('/memberships/{membership}', [MembershipController::class, 'update'])->can(Ability::Update->value, 'membership');

// Contract: inventory.md
Route::get('/stock-items', [StockItemController::class, 'index'])->can(Ability::ViewAny->value, StockItem::class);
Route::post('/stock-items', [StockItemController::class, 'store'])->can(Ability::Create->value, StockItem::class);
Route::get('/stock-items/{stockItem}', [StockItemController::class, 'show'])->can(Ability::View->value, 'stockItem');
Route::delete('/stock-items/{stockItem}', [StockItemController::class, 'destroy'])->can(Ability::Delete->value, 'stockItem');
Route::post('/warehouses', [WarehouseController::class, 'store'])->can(Ability::Create->value, Warehouse::class);
Route::post('/stock-movements', [StockMovementController::class, 'store'])
    ->can(Ability::Create->value, StockItem::class)
    ->middleware($sensitiveWrite);

// Contract: finance.md
Route::post('/accounts', [AccountController::class, 'store'])->can(Ability::Create->value, Account::class);
Route::get('/accounts/{account}', [AccountController::class, 'show'])->can(Ability::View->value, 'account');
Route::delete('/accounts/{account}', [AccountController::class, 'destroy'])->can(Ability::Delete->value, 'account');
Route::post('/invoices', [InvoiceController::class, 'store'])
    ->can(Ability::Create->value, Invoice::class)
    ->middleware($sensitiveWrite);
Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->can(Ability::View->value, 'invoice');
Route::post('/invoices/{invoice}/payments', [InvoiceController::class, 'storePayment'])
    ->can(Ability::Update->value, 'invoice')
    ->middleware($sensitiveWrite);

// Contract: procurement.md
Route::post('/suppliers', [SupplierController::class, 'store'])->can(Ability::Create->value, Supplier::class);
Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->can(Ability::Delete->value, 'supplier');
Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])
    ->can(Ability::Create->value, PurchaseOrder::class)
    ->middleware($sensitiveWrite);
Route::get('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->can(Ability::View->value, 'purchaseOrder');
Route::post('/purchase-orders/{purchaseOrder}/lines/{line}/receipts', [PurchaseOrderController::class, 'storeReceipt'])
    ->can(Ability::Update->value, 'purchaseOrder')
    ->middleware([EnsureOwnership::of('purchaseOrder', 'line'), ...$sensitiveWrite]);
