<?php

namespace App\Http\Controllers;

use App\Models\CafeTable;
use App\Models\PosSale;
use App\Models\PosShift;
use App\Models\User;
use App\Models\WarehouseItem;
use App\Services\PosSaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CafeFloorPlanController extends Controller
{
    public function index(Request $request): Response
    {
        $organizationId = $this->organizationId($request);
        $userId = $request->user()?->getAuthIdentifier();
        $userId = $userId === null ? null : (int) $userId;
        $tables = CafeTable::query()
            ->where('organization_id', $organizationId)
            ->orderBy('sort_order')
            ->orderBy('zone')
            ->orderBy('name')
            ->get();

        return Inertia::render('business/cafe/floor-plan', [
            'tables' => $tables->map(fn (CafeTable $table): array => $this->tablePayload($table)),
            'metrics' => [
                [
                    'label' => 'Столов',
                    'value' => (string) $tables->count(),
                    'detail' => 'На текущей карте зала',
                ],
                [
                    'label' => 'Посадочных мест',
                    'value' => (string) $tables->sum('seats'),
                    'detail' => 'По всем активным зонам',
                ],
                [
                    'label' => 'Занято',
                    'value' => (string) $tables->where('status', CafeTable::STATUS_OCCUPIED)->count(),
                    'detail' => 'Отмечено на карте',
                ],
                [
                    'label' => 'Брони',
                    'value' => (string) $tables->where('status', CafeTable::STATUS_RESERVED)->count(),
                    'detail' => 'Столы в резерве',
                ],
            ],
            'zones' => $tables
                ->pluck('zone')
                ->merge(['Основной зал', 'Бар', 'VIP', 'Летняя терраса'])
                ->unique()
                ->values()
                ->all(),
            'statusOptions' => $this->options(CafeTable::statusLabels()),
            'shapeOptions' => $this->options(CafeTable::shapeLabels()),
            'currentShift' => $this->currentShiftPayload($organizationId, $userId),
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
            'canManage' => $request->user() instanceof User && $request->user()->isAdministrator(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdministrator($request);
        $organizationId = $this->organizationId($request);
        $validated = $this->validateTable($request, $organizationId);

        CafeTable::query()->create([
            ...$validated,
            'organization_id' => $organizationId,
            'sort_order' => (int) CafeTable::query()
                ->where('organization_id', $organizationId)
                ->max('sort_order') + 1,
        ]);

        return to_route('cafe.floor-plan');
    }

    public function storeOrder(Request $request, CafeTable $table, PosSaleService $posSaleService): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $this->ensureSameOrganization($table->organization_id, $organizationId);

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
            $table->id,
        );

        return to_route('cafe.floor-plan')->with('sale', [
            'id' => $sale->id,
            'number' => $sale->number,
            'table' => $table->name,
        ]);
    }

    public function update(Request $request, CafeTable $table): RedirectResponse
    {
        $this->ensureAdministrator($request);
        $organizationId = $this->organizationId($request);
        $this->ensureSameOrganization($table->organization_id, $organizationId);

        $table->update(
            $request->boolean('map_editing')
                ? $this->validateTable($request, $organizationId, $table)
                : $this->validateTableStatus($request)
        );

        return to_route('cafe.floor-plan');
    }

    /**
     * @return array<string, mixed>
     */
    private function tablePayload(CafeTable $table): array
    {
        return [
            'id' => $table->id,
            'name' => $table->name,
            'zone' => $table->zone,
            'seats' => $table->seats,
            'status' => $table->status,
            'status_label' => $table->statusLabel(),
            'shape' => $table->shape,
            'shape_label' => $table->shapeLabel(),
            'x_position' => $table->x_position,
            'y_position' => $table->y_position,
            'sort_order' => $table->sort_order,
        ];
    }

    /**
     * @param  array<string, string>  $labels
     * @return array<int, array{value: string, label: string}>
     */
    private function options(array $labels): array
    {
        return collect($labels)
            ->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{id: int, opened_at: string}|null
     */
    private function currentShiftPayload(int $organizationId, ?int $userId): ?array
    {
        $currentShift = PosShift::query()
            ->where('organization_id', $organizationId)
            ->where('user_id', $userId)
            ->whereNull('closed_at')
            ->latest('opened_at')
            ->first();

        if (! $currentShift instanceof PosShift) {
            return null;
        }

        return [
            'id' => $currentShift->id,
            'opened_at' => $currentShift->opened_at->format('d.m.Y H:i'),
        ];
    }

    /**
     * @return array{name: string, zone: string, seats: int|string, status: string, shape: string, x_position: int|string, y_position: int|string}
     */
    private function validateTable(Request $request, int $organizationId, ?CafeTable $table = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('cafe_tables', 'name')
                    ->where('organization_id', $organizationId)
                    ->ignore($table?->id),
            ],
            'zone' => ['required', 'string', 'max:80'],
            'seats' => ['required', 'integer', 'min:1', 'max:20'],
            'status' => ['required', Rule::in(CafeTable::statuses())],
            'shape' => ['required', Rule::in(CafeTable::shapes())],
            'x_position' => ['required', 'integer', 'min:8', 'max:92'],
            'y_position' => ['required', 'integer', 'min:8', 'max:92'],
        ]);
    }

    /**
     * @return array{status: string}
     */
    private function validateTableStatus(Request $request): array
    {
        return $request->validate([
            'status' => ['required', Rule::in(CafeTable::statuses())],
        ]);
    }

    private function ensureAdministrator(Request $request): void
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->isAdministrator(), 403);
    }
}
