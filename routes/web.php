<?php

use App\Http\Controllers\PosController;
use App\Http\Controllers\PosShiftController;
use App\Http\Controllers\SalesReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use App\Models\PosSale;
use App\Models\PosShift;
use App\Models\WarehouseItem;
use App\Support\AccessPages;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        $today = Carbon::today();

        $recentSales = PosSale::query()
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
                'total_sales' => PosSale::query()->count(),
                'today_sales' => PosSale::query()
                    ->whereDate('created_at', $today)
                    ->count(),
                'revenue_today' => (float) PosSale::query()
                    ->whereDate('created_at', $today)
                    ->sum('total_amount'),
                'products' => WarehouseItem::query()->count(),
                'active_shifts' => PosShift::query()
                    ->whereNull('closed_at')
                    ->count(),
                'low_stock_items' => WarehouseItem::query()
                    ->where('quantity', '<', 10)
                    ->count(),
            ],
            'recentSales' => $recentSales,
            'lowStockItems' => WarehouseItem::query()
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
    })->middleware('page.access:'.AccessPages::DASHBOARD)->name('dashboard');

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
});

require __DIR__.'/settings.php';
