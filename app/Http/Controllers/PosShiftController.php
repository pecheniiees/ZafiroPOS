<?php

namespace App\Http\Controllers;

use App\Models\PosSale;
use App\Models\PosShift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosShiftController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);

        $validated = $request->validate([
            'opening_cash_amount' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
        ]);

        $userId = $request->user()?->getAuthIdentifier();

        if (PosShift::query()
            ->where('organization_id', $organizationId)
            ->where('user_id', $userId)
            ->whereNull('closed_at')
            ->exists()
        ) {
            throw ValidationException::withMessages([
                'opening_cash_amount' => 'У вас уже есть открытая смена.',
            ]);
        }

        PosShift::query()->create([
            'organization_id' => $organizationId,
            'user_id' => $userId,
            'opened_at' => now(),
            'opening_cash_amount' => $validated['opening_cash_amount'],
        ]);

        return to_route('pos.index');
    }

    public function close(Request $request, PosShift $shift): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $this->ensureSameOrganization($shift->organization_id, $organizationId);

        $validated = $request->validate([
            'closing_cash_amount' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $userId = $request->user()?->getAuthIdentifier();

        if ($shift->user_id !== $userId || ! $shift->isOpen()) {
            throw ValidationException::withMessages([
                'closing_cash_amount' => 'Эту смену нельзя закрыть.',
            ]);
        }

        $shift = DB::transaction(function () use ($shift, $validated, $organizationId): PosShift {
            $lockedShift = PosShift::query()
                ->where('organization_id', $organizationId)
                ->whereKey($shift->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedShift->isOpen()) {
                throw ValidationException::withMessages([
                    'closing_cash_amount' => 'Смена уже закрыта.',
                ]);
            }

            $cashSales = (float) PosSale::query()
                ->where('organization_id', $organizationId)
                ->where('pos_shift_id', $lockedShift->id)
                ->where('payment_method', PosSale::PAYMENT_CASH)
                ->sum('total_amount');
            $cardSales = (float) PosSale::query()
                ->where('organization_id', $organizationId)
                ->where('pos_shift_id', $lockedShift->id)
                ->where('payment_method', PosSale::PAYMENT_CARD)
                ->sum('total_amount');
            $totalSales = $cashSales + $cardSales;
            $salesCount = PosSale::query()
                ->where('organization_id', $organizationId)
                ->where('pos_shift_id', $lockedShift->id)
                ->count();
            $expectedCash = (float) $lockedShift->opening_cash_amount + $cashSales;
            $closingCash = (float) $validated['closing_cash_amount'];

            $lockedShift->update([
                'closed_at' => now(),
                'cash_sales_amount' => $cashSales,
                'card_sales_amount' => $cardSales,
                'total_sales_amount' => $totalSales,
                'sales_count' => $salesCount,
                'expected_cash_amount' => $expectedCash,
                'closing_cash_amount' => $closingCash,
                'difference_amount' => $closingCash - $expectedCash,
                'comment' => $validated['comment'] ?? null,
            ]);

            return $lockedShift;
        });

        return to_route('pos.index')->with('shiftClosed', [
            'id' => $shift->id,
            'opened_at' => $shift->opened_at->format('d.m.Y H:i'),
            'closed_at' => $shift->closed_at?->format('d.m.Y H:i'),
            'opening_cash_amount' => (float) $shift->opening_cash_amount,
            'cash_sales_amount' => (float) $shift->cash_sales_amount,
            'card_sales_amount' => (float) $shift->card_sales_amount,
            'total_sales_amount' => (float) $shift->total_sales_amount,
            'sales_count' => $shift->sales_count,
            'expected_cash_amount' => (float) $shift->expected_cash_amount,
            'closing_cash_amount' => (float) $shift->closing_cash_amount,
            'difference_amount' => (float) $shift->difference_amount,
        ]);
    }
}
