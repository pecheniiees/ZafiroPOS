<?php

use App\Http\Controllers\Admin\OrganizationController as AdminOrganizationController;
use App\Http\Controllers\CafeFloorPlanController;
use App\Http\Controllers\CafeMenuCardController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PosShiftController;
use App\Http\Controllers\SalesReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WhatsappInboxController;
use App\Models\PosSale;
use App\Models\PosShift;
use App\Models\User;
use App\Models\WarehouseItem;
use App\Support\AccessPages;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function (Request $request) {
        $user = $request->user();

        if ($user instanceof User && $user->isPlatformAdministrator()) {
            return to_route('admin.organizations.index');
        }

        abort_unless($user instanceof User && $user->organization?->isEnabled(), 403);
        abort_unless(AccessPages::canAccess($user, AccessPages::DASHBOARD), 403);

        $organizationId = $user->organization_id;
        abort_unless($organizationId !== null, 403);

        $today = Carbon::today();

        $recentSales = PosSale::query()
            ->where('organization_id', $organizationId)
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn (PosSale $sale) => [
                'id' => $sale->id,
                'number' => $sale->number,
                'payment_method' => $sale->payment_method,
                'total_amount' => (float) $sale->total_amount,
                'created_at' => $sale->created_at?->format('d.m.Y H:i'),
            ]);

        return Inertia::render('dashboard', [
            'summary' => [
                'total_sales' => PosSale::query()
                    ->where('organization_id', $organizationId)
                    ->count(),
                'today_sales' => PosSale::query()
                    ->where('organization_id', $organizationId)
                    ->whereDate('created_at', $today)
                    ->count(),
                'revenue_today' => (float) PosSale::query()
                    ->where('organization_id', $organizationId)
                    ->whereDate('created_at', $today)
                    ->sum('total_amount'),
                'products' => WarehouseItem::query()
                    ->where('organization_id', $organizationId)
                    ->count(),
                'active_shifts' => PosShift::query()
                    ->where('organization_id', $organizationId)
                    ->whereNull('closed_at')
                    ->count(),
                'low_stock_items' => WarehouseItem::query()
                    ->where('organization_id', $organizationId)
                    ->where('quantity', '<', 10)
                    ->count(),
            ],
            'recentSales' => $recentSales,
            'lowStockItems' => WarehouseItem::query()
                ->where('organization_id', $organizationId)
                ->where('quantity', '<', 10)
                ->orderBy('quantity')
                ->limit(5)
                ->get()
                ->map(fn (WarehouseItem $item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'quantity' => $item->quantity,
                ]),
        ]);
    })->name('dashboard');

    Route::middleware('platform.admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('organizations', [AdminOrganizationController::class, 'index'])
                ->name('organizations.index');
            Route::post('organizations', [AdminOrganizationController::class, 'store'])
                ->name('organizations.store');
            Route::patch('organizations/{organization}', [AdminOrganizationController::class, 'update'])
                ->name('organizations.update');
            Route::patch('organizations/{organization}/enable', [AdminOrganizationController::class, 'enable'])
                ->name('organizations.enable');
            Route::patch('organizations/{organization}/disable', [AdminOrganizationController::class, 'disable'])
                ->name('organizations.disable');
        });
});

Route::middleware(['auth', 'verified', 'organization'])->group(function () {
    Route::get('whatsapp', [WhatsappInboxController::class, 'index'])->name('whatsapp.index');
    Route::post('whatsapp/{conversation}/messages', [WhatsappInboxController::class, 'send'])->name('whatsapp.messages.send');

    Route::middleware('page.access:'.AccessPages::POS)->group(function () {
        Route::get('pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('pos/sales', [PosController::class, 'store'])->name('pos.sales.store');
        Route::post('pos/shifts', [PosShiftController::class, 'store'])->name('pos.shifts.store');
        Route::patch('pos/shifts/{shift}/close', [PosShiftController::class, 'close'])->name('pos.shifts.close');
    });

    Route::get('reports/sales', [SalesReportController::class, 'index'])
        ->middleware('page.access:'.AccessPages::REPORTS_SALES)
        ->name('reports.sales');

    Route::middleware('page.access:'.AccessPages::USERS)->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
    });

    Route::middleware('page.access:'.AccessPages::WAREHOUSE)->group(function () {
        Route::get('warehouse', [WarehouseController::class, 'index'])->name('warehouse.index');
        Route::post('warehouse', [WarehouseController::class, 'store'])->name('warehouse.store');
        Route::patch('warehouse/{item}', [WarehouseController::class, 'update'])->name('warehouse.update');
        Route::post('warehouse/{item}/receipt', [WarehouseController::class, 'receipt'])->name('warehouse.receipt');
        Route::post('warehouse/{item}/write-off', [WarehouseController::class, 'writeOff'])->name('warehouse.write-off');
    });

    Route::middleware('page.access:'.AccessPages::CAFE_MENU_CARDS)->group(function () {
        Route::get('cafe/menu-cards', [CafeMenuCardController::class, 'index'])
            ->name('cafe.menu-cards');
        Route::post('cafe/menu-cards', [CafeMenuCardController::class, 'store'])
            ->name('cafe.menu-cards.store');
    });

    Route::inertia('cafe/recipe-costing', 'business/cafe/recipe-costing')
        ->middleware('page.access:'.AccessPages::CAFE_RECIPE_COSTING)
        ->name('cafe.recipe-costing');

    Route::middleware('page.access:'.AccessPages::CAFE_FLOOR_PLAN)->group(function () {
        Route::get('cafe/floor-plan', [CafeFloorPlanController::class, 'index'])
            ->name('cafe.floor-plan');
        Route::post('cafe/floor-plan/tables', [CafeFloorPlanController::class, 'store'])
            ->name('cafe.floor-plan.tables.store');
        Route::patch('cafe/floor-plan/tables/{table}', [CafeFloorPlanController::class, 'update'])
            ->name('cafe.floor-plan.tables.update');
        Route::post('cafe/floor-plan/tables/{table}/orders', [CafeFloorPlanController::class, 'storeOrder'])
            ->name('cafe.floor-plan.tables.orders.store');
    });

    Route::inertia('clothing/assortment', 'business/clothing/assortment')
        ->middleware('page.access:'.AccessPages::CLOTHING_ASSORTMENT)
        ->name('clothing.assortment');

    Route::inertia('clothing/sizes', 'business/clothing/sizes')
        ->middleware('page.access:'.AccessPages::CLOTHING_SIZES)
        ->name('clothing.sizes');

    Route::inertia('clothing/collections', 'business/clothing/collections')
        ->middleware('page.access:'.AccessPages::CLOTHING_COLLECTIONS)
        ->name('clothing.collections');
});

require __DIR__.'/settings.php';
