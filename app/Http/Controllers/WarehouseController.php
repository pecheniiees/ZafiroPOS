<?php

namespace App\Http\Controllers;

use App\Models\WarehouseItem;
use App\Models\WarehouseMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class WarehouseController extends Controller
{
    public function index(Request $request): Response
    {
        $organizationId = $this->organizationId($request);

        return Inertia::render('warehouse/index', [
            'items' => WarehouseItem::query()
                ->where('organization_id', $organizationId)
                ->orderBy('name')
                ->get()
                ->map(fn (WarehouseItem $item): array => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'barcode' => $item->barcode,
                    'image_url' => $item->image_path ? Storage::disk('public')->url($item->image_path) : null,
                    'quantity' => $item->quantity,
                    'purchase_price' => (float) $item->purchase_price,
                    'sale_price' => (float) $item->sale_price,
                    'created_at' => $item->created_at?->format('d.m.Y H:i'),
                ]),
            'movements' => WarehouseMovement::query()
                ->with('item:id,name,barcode')
                ->where('organization_id', $organizationId)
                ->latest()
                ->limit(12)
                ->get()
                ->map(fn (WarehouseMovement $movement): array => [
                    'id' => $movement->id,
                    'type' => $movement->type,
                    'quantity' => $movement->quantity,
                    'comment' => $movement->comment,
                    'created_at' => $movement->created_at?->format('d.m.Y H:i'),
                    'item_name' => $movement->item?->name,
                    'barcode' => $movement->item?->barcode,
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'barcode' => [
                'nullable',
                'digits:13',
                Rule::unique('warehouse_items', 'barcode')
                    ->where('organization_id', $organizationId),
            ],
            'image' => ['nullable', 'image', 'max:4096'],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'purchase_price' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'sale_price' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
        ]);

        DB::transaction(function () use ($request, $validated, $organizationId): void {
            $quantity = (int) $validated['quantity'];

            $item = WarehouseItem::query()->create([
                'organization_id' => $organizationId,
                'name' => $validated['name'],
                'barcode' => $validated['barcode'] ?: WarehouseItem::makeBarcodeForOrganization($organizationId),
                'image_path' => $this->storeImage($request, $organizationId),
                'quantity' => $quantity,
                'purchase_price' => $validated['purchase_price'],
                'sale_price' => $validated['sale_price'],
            ]);

            if ($quantity > 0) {
                $item->movements()->create([
                    'organization_id' => $organizationId,
                    'type' => WarehouseMovement::TYPE_RECEIPT,
                    'quantity' => $quantity,
                    'comment' => 'Начальный остаток',
                ]);
            }
        });

        return to_route('warehouse.index');
    }

    public function update(Request $request, WarehouseItem $item): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $this->ensureSameOrganization($item->organization_id, $organizationId);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'barcode' => [
                'required',
                'digits:13',
                Rule::unique('warehouse_items', 'barcode')
                    ->where('organization_id', $organizationId)
                    ->ignore($item->id),
            ],
            'image' => ['nullable', 'image', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
            'purchase_price' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'sale_price' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
        ]);

        $imagePath = $item->image_path;

        if ($request->hasFile('image')) {
            $this->deleteImage($item);
            $imagePath = $this->storeImage($request, $organizationId);
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($item);
            $imagePath = null;
        }

        $item->update([
            'name' => $validated['name'],
            'barcode' => $validated['barcode'],
            'image_path' => $imagePath,
            'purchase_price' => $validated['purchase_price'],
            'sale_price' => $validated['sale_price'],
        ]);

        return to_route('warehouse.index');
    }

    public function receipt(Request $request, WarehouseItem $item): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $this->ensureSameOrganization($item->organization_id, $organizationId);
        $validated = $this->validateMovement($request);

        DB::transaction(function () use ($item, $validated, $organizationId): void {
            $quantity = (int) $validated['quantity'];
            $lockedItem = WarehouseItem::query()
                ->where('organization_id', $organizationId)
                ->whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedItem->increment('quantity', $quantity);
            $lockedItem->movements()->create([
                'organization_id' => $organizationId,
                'type' => WarehouseMovement::TYPE_RECEIPT,
                'quantity' => $quantity,
                'comment' => $validated['comment'] ?? null,
            ]);
        });

        return to_route('warehouse.index');
    }

    public function writeOff(Request $request, WarehouseItem $item): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $this->ensureSameOrganization($item->organization_id, $organizationId);
        $validated = $this->validateMovement($request);

        DB::transaction(function () use ($item, $validated, $organizationId): void {
            $quantity = (int) $validated['quantity'];
            $lockedItem = WarehouseItem::query()
                ->where('organization_id', $organizationId)
                ->whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($quantity > $lockedItem->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'Нельзя списать больше текущего остатка.',
                ]);
            }

            $lockedItem->decrement('quantity', $quantity);
            $lockedItem->movements()->create([
                'organization_id' => $organizationId,
                'type' => WarehouseMovement::TYPE_WRITE_OFF,
                'quantity' => $quantity,
                'comment' => $validated['comment'] ?? null,
            ]);
        });

        return to_route('warehouse.index');
    }

    /**
     * @return array{quantity: int|string, comment?: string|null}
     */
    private function validateMovement(Request $request): array
    {
        return $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);
    }

    private function storeImage(Request $request, int $organizationId): ?string
    {
        $file = $request->file('image');

        if (! $file instanceof UploadedFile) {
            return null;
        }

        $path = $file->store("organizations/{$organizationId}/warehouse-items", 'public');

        if ($path === false) {
            throw ValidationException::withMessages([
                'image' => 'Не удалось сохранить картинку товара.',
            ]);
        }

        return $path;
    }

    private function deleteImage(WarehouseItem $item): void
    {
        if (! $item->image_path) {
            return;
        }

        Storage::disk('public')->delete($item->image_path);
    }
}
