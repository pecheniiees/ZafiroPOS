<?php

namespace App\Http\Controllers;

use App\Models\PosSale;
use App\Models\PosShift;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SalesReportController extends Controller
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

        $sales = PosSale::query()
            ->with(['cashier:id,name', 'items:id,pos_sale_id,quantity', 'shift:id,opened_at,closed_at'])
            ->where('organization_id', $organizationId)
            ->when($currentShift, fn ($query) => $query->where(function ($query) use ($currentShift): void {
                $query
                    ->whereNull('pos_shift_id')
                    ->orWhere('pos_shift_id', '!=', $currentShift->id);
            }))
            ->latest()
            ->limit(100)
            ->get();

        return Inertia::render('reports/sales', [
            'summary' => [
                'sales_count' => $sales->count(),
                'items_quantity' => $sales->sum(fn (PosSale $sale): int => $sale->items->sum('quantity')),
                'cash_amount' => (float) $sales
                    ->where('payment_method', PosSale::PAYMENT_CASH)
                    ->sum('total_amount'),
                'card_amount' => (float) $sales
                    ->where('payment_method', PosSale::PAYMENT_CARD)
                    ->sum('total_amount'),
                'total_amount' => (float) $sales->sum('total_amount'),
            ],
            'sales' => $sales->map(fn (PosSale $sale): array => [
                'id' => $sale->id,
                'number' => $sale->number,
                'cashier_name' => $sale->cashier?->name,
                'payment_method' => $sale->payment_method,
                'total_amount' => (float) $sale->total_amount,
                'paid_amount' => (float) $sale->paid_amount,
                'change_amount' => (float) $sale->change_amount,
                'items_quantity' => $sale->items->sum('quantity'),
                'created_at' => $sale->created_at?->format('d.m.Y H:i'),
                'shift' => $sale->shift ? [
                    'id' => $sale->shift->id,
                    'opened_at' => $sale->shift->opened_at->format('d.m.Y H:i'),
                    'closed_at' => $sale->shift->closed_at?->format('d.m.Y H:i'),
                ] : null,
            ]),
        ]);
    }
}
