<?php

namespace App\Http\Controllers;

use App\Models\PosSale;
use App\Models\PosShift;
use App\Models\WarehouseItem;
use App\Services\PosSaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    public function index(Request $request): Response
    {
        $organizationId = $this->organizationId($request);
        $userId = $request->user()?->getAuthIdentifier();
        $currentShift = PosShift::query()
            ->where('organization_id', $organizationId)
            ->where('user_id', $userId)
            ->whereNull('closed_at')
            ->latest('opened_at')
            ->first();

        return Inertia::render('pos/index', [
            'currentShift' => $currentShift ? $this->shiftPayload($currentShift) : null,
            'recentShifts' => PosShift::query()
                ->where('organization_id', $organizationId)
                ->where('user_id', $userId)
                ->whereNotNull('closed_at')
                ->latest('closed_at')
                ->limit(6)
                ->get()
                ->map(fn (PosShift $shift): array => $this->shiftPayload($shift)),
            'products' => WarehouseItem::query()
                ->where('organization_id', $organizationId)
                ->where('quantity', '>', 0)
                ->orderBy('name')
                ->get()
                ->map(fn (WarehouseItem $item): array => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'barcode' => $item->barcode,
                    'image_url' => $item->image_path ? Storage::disk('public')->url($item->image_path) : null,
                    'quantity' => $item->quantity,
                    'sale_price' => (float) $item->sale_price,
                ]),
            'recentSales' => PosSale::query()
                ->with('items:id,pos_sale_id,quantity')
                ->where('organization_id', $organizationId)
                ->when(
                    $currentShift,
                    fn ($query) => $query->where('pos_shift_id', $currentShift->id),
                    fn ($query) => $query->whereRaw('1 = 0'),
                )
                ->latest()
                ->limit(8)
                ->get()
                ->map(fn (PosSale $sale): array => [
                    'id' => $sale->id,
                    'number' => $sale->number,
                    'payment_method' => $sale->payment_method,
                    'total_amount' => (float) $sale->total_amount,
                    'items_quantity' => $sale->items->sum('quantity'),
                    'created_at' => $sale->created_at?->format('d.m.Y H:i'),
                ]),
        ]);
    }

    public function store(Request $request, PosSaleService $posSaleService): RedirectResponse
    {
        $organizationId = $this->organizationId($request);

        $validated = $request->validate([
            'payment_method' => ['required', Rule::in([PosSale::PAYMENT_CASH, PosSale::PAYMENT_CARD])],
            'paid_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999.99'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.id' => [
                'required',
                'integer',
                Rule::exists('warehouse_items', 'id')
                    ->where('organization_id', $organizationId),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

        $sale = $posSaleService->createSale(
            $organizationId,
            $request->user()?->getAuthIdentifier(),
            (string) $validated['payment_method'],
            (float) ($validated['paid_amount'] ?? 0),
            $validated['items'],
        );

        return to_route('pos.index')->with('sale', $this->saleReceiptPayload($sale));
    }

    /**
     * @return array<string, mixed>
     */
    private function saleReceiptPayload(PosSale $sale): array
    {
        return [
            'id' => $sale->id,
            'number' => $sale->number,
            'payment_method' => $sale->payment_method,
            'total_amount' => (float) $sale->total_amount,
            'paid_amount' => (float) $sale->paid_amount,
            'change_amount' => (float) $sale->change_amount,
            'created_at' => $sale->created_at?->format('d.m.Y H:i'),
            'items' => $sale->items->map(fn ($item): array => [
                'name' => $item->item_name,
                'barcode' => $item->barcode,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'total_price' => (float) $item->total_price,
            ])->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function shiftPayload(PosShift $shift): array
    {
        $cashSales = (float) PosSale::query()
            ->where('organization_id', $shift->organization_id)
            ->where('pos_shift_id', $shift->id)
            ->where('payment_method', PosSale::PAYMENT_CASH)
            ->sum('total_amount');
        $cardSales = (float) PosSale::query()
            ->where('organization_id', $shift->organization_id)
            ->where('pos_shift_id', $shift->id)
            ->where('payment_method', PosSale::PAYMENT_CARD)
            ->sum('total_amount');
        $totalSales = $cashSales + $cardSales;
        $salesCount = PosSale::query()
            ->where('organization_id', $shift->organization_id)
            ->where('pos_shift_id', $shift->id)
            ->count();
        $expectedCash = (float) $shift->opening_cash_amount + $cashSales;

        return [
            'id' => $shift->id,
            'opened_at' => $shift->opened_at->format('d.m.Y H:i'),
            'closed_at' => $shift->closed_at?->format('d.m.Y H:i'),
            'opening_cash_amount' => (float) $shift->opening_cash_amount,
            'cash_sales_amount' => $shift->isOpen() ? $cashSales : (float) $shift->cash_sales_amount,
            'card_sales_amount' => $shift->isOpen() ? $cardSales : (float) $shift->card_sales_amount,
            'total_sales_amount' => $shift->isOpen() ? $totalSales : (float) $shift->total_sales_amount,
            'sales_count' => $shift->isOpen() ? $salesCount : $shift->sales_count,
            'expected_cash_amount' => $shift->isOpen() ? $expectedCash : (float) $shift->expected_cash_amount,
            'closing_cash_amount' => $shift->closing_cash_amount === null ? null : (float) $shift->closing_cash_amount,
            'difference_amount' => $shift->difference_amount === null ? null : (float) $shift->difference_amount,
        ];
    }
}
