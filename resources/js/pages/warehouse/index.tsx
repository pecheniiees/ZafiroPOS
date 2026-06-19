import { Head, useForm } from '@inertiajs/react';
import {
    Barcode,
    Box,
    ClipboardList,
    ImageIcon,
    Minus,
    Pencil,
    Plus,
    Printer,
    Search,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useMemo, useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type WarehouseItem = {
    id: number;
    name: string;
    barcode: string;
    image_url: string | null;
    quantity: number;
    purchase_price: number;
    sale_price: number;
    created_at: string | null;
};

type WarehouseMovement = {
    id: number;
    type: 'receipt' | 'write_off';
    quantity: number;
    comment: string | null;
    created_at: string | null;
    item_name: string | null;
    barcode: string | null;
};

type OperationType = 'receipt' | 'write_off';

type OperationState = {
    item: WarehouseItem;
    type: OperationType;
};

const L_PATTERNS = [
    '0001101',
    '0011001',
    '0010011',
    '0111101',
    '0100011',
    '0110001',
    '0101111',
    '0111011',
    '0110111',
    '0001011',
];

const G_PATTERNS = [
    '0100111',
    '0110011',
    '0011011',
    '0100001',
    '0011101',
    '0111001',
    '0000101',
    '0010001',
    '0001001',
    '0010111',
];

const R_PATTERNS = [
    '1110010',
    '1100110',
    '1101100',
    '1000010',
    '1011100',
    '1001110',
    '1010000',
    '1000100',
    '1001000',
    '1110100',
];

const PARITY_PATTERNS = [
    'LLLLLL',
    'LLGLGG',
    'LLGGLG',
    'LLGGGL',
    'LGLLGG',
    'LGGLLG',
    'LGGGLL',
    'LGLGLG',
    'LGLGGL',
    'LGGLGL',
];

const amountFormatter = new Intl.NumberFormat('ru-RU', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

function formatAmount(value: number): string {
    return amountFormatter.format(value);
}

function ean13Checksum(base: string): string {
    const sum = base
        .split('')
        .reduce(
            (total, digit, index) =>
                total + Number(digit) * (index % 2 === 0 ? 1 : 3),
            0,
        );

    return String((10 - (sum % 10)) % 10);
}

function generateEan13(): string {
    const base = `20${Math.floor(Math.random() * 10000000000)
        .toString()
        .padStart(10, '0')}`;

    return `${base}${ean13Checksum(base)}`;
}

function buildEan13Bits(value: string): string | null {
    if (!/^\d{13}$/.test(value)) {
        return null;
    }

    const firstDigit = Number(value[0]);
    const parity = PARITY_PATTERNS[firstDigit];
    let bits = '101';

    for (let index = 1; index <= 6; index += 1) {
        const digit = Number(value[index]);
        bits +=
            parity[index - 1] === 'L' ? L_PATTERNS[digit] : G_PATTERNS[digit];
    }

    bits += '01010';

    for (let index = 7; index <= 12; index += 1) {
        bits += R_PATTERNS[Number(value[index])];
    }

    return `${bits}101`;
}

function isGuardBar(index: number): boolean {
    return index < 3 || (index >= 45 && index <= 49) || index >= 92;
}

function escapeHtml(value: string): string {
    const map: Record<string, string> = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    };

    return value.replace(/[&<>"']/g, (character) => map[character]);
}

function barcodeSvgMarkup(value: string): string {
    const bits = buildEan13Bits(value);

    if (!bits) {
        return `<div class="fallback-code">${escapeHtml(value)}</div>`;
    }

    const bars = bits
        .split('')
        .map((bit, index) => {
            if (bit !== '1') {
                return '';
            }

            const height = isGuardBar(index) ? 58 : 50;

            return `<rect x="${10 + index * 2}" y="8" width="2" height="${height}" fill="#000" />`;
        })
        .join('');

    return `<svg viewBox="0 0 210 86" width="210" height="86" role="img" aria-label="${escapeHtml(
        value,
    )}" xmlns="http://www.w3.org/2000/svg"><rect width="210" height="86" fill="#fff" />${bars}<text x="105" y="80" text-anchor="middle" font-family="Arial, sans-serif" font-size="13" letter-spacing="2">${escapeHtml(
        value,
    )}</text></svg>`;
}

function BarcodePreview({ value }: { value: string }) {
    const bits = buildEan13Bits(value);

    if (!bits) {
        return (
            <span className="font-mono text-sm text-muted-foreground">
                {value}
            </span>
        );
    }

    return (
        <svg
            viewBox="0 0 210 86"
            className="h-14 w-36 text-foreground"
            role="img"
            aria-label={value}
        >
            <rect width="210" height="86" className="fill-background" />
            {bits
                .split('')
                .map((bit, index) =>
                    bit === '1' ? (
                        <rect
                            key={index}
                            x={10 + index * 2}
                            y="8"
                            width="2"
                            height={isGuardBar(index) ? 58 : 50}
                            fill="currentColor"
                        />
                    ) : null,
                )}
            <text
                x="105"
                y="80"
                textAnchor="middle"
                className="fill-current font-mono text-[13px]"
            >
                {value}
            </text>
        </svg>
    );
}

function ProductImage({ item }: { item: WarehouseItem }) {
    if (item.image_url) {
        return (
            <img
                src={item.image_url}
                alt={item.name}
                className="size-12 rounded-md border object-cover"
                loading="lazy"
            />
        );
    }

    return (
        <div className="flex size-12 items-center justify-center rounded-md border bg-muted text-muted-foreground">
            <ImageIcon className="size-5" />
        </div>
    );
}

function printBarcode(item: WarehouseItem): void {
    const printWindow = window.open('', '_blank', 'width=420,height=520');

    if (!printWindow) {
        return;
    }

    printWindow.document.write(`<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8" />
<title>${escapeHtml(item.name)} - ${escapeHtml(item.barcode)}</title>
<style>
@page { size: 58mm 40mm; margin: 3mm; }
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; color: #000; background: #fff; }
.label { display: flex; width: 52mm; min-height: 34mm; flex-direction: column; align-items: center; justify-content: center; gap: 2mm; }
.name { max-width: 52mm; overflow: hidden; text-align: center; font-size: 11px; font-weight: 700; line-height: 1.2; text-overflow: ellipsis; white-space: nowrap; }
.price { font-size: 12px; font-weight: 700; }
.fallback-code { border: 1px solid #000; padding: 6px 10px; font-family: monospace; font-size: 14px; }
</style>
</head>
<body>
<div class="label">
<div class="name">${escapeHtml(item.name)}</div>
${barcodeSvgMarkup(item.barcode)}
<div class="price">${formatAmount(item.sale_price)}</div>
</div>
<script>
window.addEventListener('load', function () {
    window.print();
    setTimeout(function () { window.close(); }, 200);
});
</script>
</body>
</html>`);
    printWindow.document.close();
}

export default function WarehouseIndex({
    items,
    movements,
}: {
    items: WarehouseItem[];
    movements: WarehouseMovement[];
}) {
    const [query, setQuery] = useState('');
    const [operation, setOperation] = useState<OperationState | null>(null);
    const [editItem, setEditItem] = useState<WarehouseItem | null>(null);

    const createForm = useForm<{
        name: string;
        quantity: string;
        barcode: string;
        purchase_price: string;
        sale_price: string;
        image: File | null;
    }>({
        name: '',
        quantity: '0',
        barcode: '',
        purchase_price: '0',
        sale_price: '0',
        image: null,
    });

    const operationForm = useForm({
        quantity: '1',
        comment: '',
    });

    const editForm = useForm<{
        _method: 'patch';
        name: string;
        barcode: string;
        purchase_price: string;
        sale_price: string;
        image: File | null;
        remove_image: boolean;
    }>({
        _method: 'patch',
        name: '',
        barcode: '',
        purchase_price: '',
        sale_price: '',
        image: null,
        remove_image: false,
    });

    const filteredItems = useMemo(() => {
        const needle = query.trim().toLowerCase();

        if (!needle) {
            return items;
        }

        return items.filter(
            (item) =>
                item.name.toLowerCase().includes(needle) ||
                item.barcode.includes(needle),
        );
    }, [items, query]);

    const totals = useMemo(
        () =>
            items.reduce(
                (accumulator, item) => ({
                    positions: accumulator.positions + 1,
                    quantity: accumulator.quantity + item.quantity,
                    purchaseValue:
                        accumulator.purchaseValue +
                        item.quantity * item.purchase_price,
                    saleValue:
                        accumulator.saleValue + item.quantity * item.sale_price,
                }),
                {
                    positions: 0,
                    quantity: 0,
                    purchaseValue: 0,
                    saleValue: 0,
                },
            ),
        [items],
    );

    const handleCreateSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        createForm.post('/warehouse', {
            preserveScroll: true,
            onSuccess: () =>
                createForm.setData({
                    name: '',
                    quantity: '0',
                    barcode: '',
                    purchase_price: '0',
                    sale_price: '0',
                    image: null,
                }),
            forceFormData: true,
        });
    };

    const handleOperationSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!operation) {
            return;
        }

        const action =
            operation.type === 'receipt'
                ? `/warehouse/${operation.item.id}/receipt`
                : `/warehouse/${operation.item.id}/write-off`;

        operationForm.post(action, {
            preserveScroll: true,
            onSuccess: () => {
                operationForm.setData({ quantity: '1', comment: '' });
                setOperation(null);
            },
        });
    };

    const handleEditSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!editItem) {
            return;
        }

        editForm.post(`/warehouse/${editItem.id}`, {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => setEditItem(null),
        });
    };

    const openOperation = (item: WarehouseItem, type: OperationType) => {
        operationForm.clearErrors();
        operationForm.setData({ quantity: '1', comment: '' });
        setOperation({ item, type });
    };

    const openEdit = (item: WarehouseItem) => {
        editForm.clearErrors();
        editForm.setData({
            _method: 'patch',
            name: item.name,
            barcode: item.barcode,
            purchase_price: String(item.purchase_price),
            sale_price: String(item.sale_price),
            image: null,
            remove_image: false,
        });
        setEditItem(item);
    };

    const operationTitle =
        operation?.type === 'receipt' ? 'Оприходование' : 'Списание';

    return (
        <>
            <Head title="Склад" />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-hidden p-4">
                <div className="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-normal">
                            Склад
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Остатки, цены, штрихкоды и движения товаров
                        </p>
                    </div>

                    <div className="relative w-full lg:w-80">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            className="pl-9"
                            placeholder="Поиск по складу"
                        />
                    </div>
                </div>

                <div className="grid gap-3 md:grid-cols-4">
                    <div className="rounded-lg border bg-card p-4">
                        <div className="flex items-center gap-2 text-sm text-muted-foreground">
                            <Box className="size-4" />
                            Позиций
                        </div>
                        <div className="mt-2 text-2xl font-semibold">
                            {totals.positions}
                        </div>
                    </div>
                    <div className="rounded-lg border bg-card p-4">
                        <div className="flex items-center gap-2 text-sm text-muted-foreground">
                            <ClipboardList className="size-4" />
                            Количество
                        </div>
                        <div className="mt-2 text-2xl font-semibold">
                            {totals.quantity}
                        </div>
                    </div>
                    <div className="rounded-lg border bg-card p-4">
                        <div className="text-sm text-muted-foreground">
                            Себестоимость
                        </div>
                        <div className="mt-2 text-2xl font-semibold">
                            {formatAmount(totals.purchaseValue)}
                        </div>
                    </div>
                    <div className="rounded-lg border bg-card p-4">
                        <div className="text-sm text-muted-foreground">
                            Потенц. выручка
                        </div>
                        <div className="mt-2 text-2xl font-semibold">
                            {formatAmount(totals.saleValue)}
                        </div>
                    </div>
                </div>

                <div className="grid gap-4 xl:grid-cols-[380px_minmax(0,1fr)]">
                    <section className="rounded-lg border bg-card p-4">
                        <div className="mb-4 flex items-center gap-2">
                            <Plus className="size-5" />
                            <h2 className="text-lg font-semibold">
                                Новый товар
                            </h2>
                        </div>

                        <form
                            className="space-y-4"
                            onSubmit={handleCreateSubmit}
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="name">Наименование</Label>
                                <Input
                                    id="name"
                                    value={createForm.data.name}
                                    onChange={(event) =>
                                        createForm.setData(
                                            'name',
                                            event.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError message={createForm.errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="barcode">Штрихкод</Label>
                                <div className="flex gap-2">
                                    <Input
                                        id="barcode"
                                        value={createForm.data.barcode}
                                        onChange={(event) =>
                                            createForm.setData(
                                                'barcode',
                                                event.target.value,
                                            )
                                        }
                                        inputMode="numeric"
                                        maxLength={13}
                                        placeholder="EAN-13"
                                    />
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        onClick={() =>
                                            createForm.setData(
                                                'barcode',
                                                generateEan13(),
                                            )
                                        }
                                        aria-label="Сгенерировать штрихкод"
                                    >
                                        <Barcode className="size-4" />
                                    </Button>
                                </div>
                                <InputError
                                    message={createForm.errors.barcode}
                                />
                            </div>

                            <div className="grid grid-cols-2 gap-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="quantity">Количество</Label>
                                    <Input
                                        id="quantity"
                                        type="number"
                                        min="0"
                                        step="1"
                                        value={createForm.data.quantity}
                                        onChange={(event) =>
                                            createForm.setData(
                                                'quantity',
                                                event.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <InputError
                                        message={createForm.errors.quantity}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="purchase_price">
                                        Цена закупки
                                    </Label>
                                    <Input
                                        id="purchase_price"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        value={createForm.data.purchase_price}
                                        onChange={(event) =>
                                            createForm.setData(
                                                'purchase_price',
                                                event.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <InputError
                                        message={
                                            createForm.errors.purchase_price
                                        }
                                    />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="sale_price">Цена продажи</Label>
                                <Input
                                    id="sale_price"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={createForm.data.sale_price}
                                    onChange={(event) =>
                                        createForm.setData(
                                            'sale_price',
                                            event.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError
                                    message={createForm.errors.sale_price}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="image">Картинка</Label>
                                <Input
                                    id="image"
                                    type="file"
                                    accept="image/*"
                                    onChange={(event) =>
                                        createForm.setData(
                                            'image',
                                            event.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                                {createForm.data.image && (
                                    <div className="text-xs text-muted-foreground">
                                        {createForm.data.image.name}
                                    </div>
                                )}
                                <InputError message={createForm.errors.image} />
                            </div>

                            <Button
                                type="submit"
                                className="w-full"
                                disabled={createForm.processing}
                            >
                                <Plus className="size-4" />
                                Добавить
                            </Button>
                        </form>
                    </section>

                    <section className="min-w-0 rounded-lg border bg-card">
                        <div className="flex items-center justify-between gap-3 border-b p-4">
                            <h2 className="text-lg font-semibold">Товары</h2>
                            <Badge variant="secondary">
                                {filteredItems.length}
                            </Badge>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[900px] text-sm">
                                <thead className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3">
                                            Наименование
                                        </th>
                                        <th className="px-4 py-3">Остаток</th>
                                        <th className="px-4 py-3">Штрихкод</th>
                                        <th className="px-4 py-3">
                                            Цена закупки
                                        </th>
                                        <th className="px-4 py-3">
                                            Цена продажи
                                        </th>
                                        <th className="px-4 py-3">Сумма</th>
                                        <th className="px-4 py-3 text-right">
                                            Действия
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {filteredItems.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={7}
                                                className="px-4 py-10 text-center text-muted-foreground"
                                            >
                                                Товары не найдены
                                            </td>
                                        </tr>
                                    )}

                                    {filteredItems.map((item) => (
                                        <tr
                                            key={item.id}
                                            className="border-b last:border-0"
                                        >
                                            <td className="px-4 py-3">
                                                <div className="flex items-center gap-3">
                                                    <ProductImage item={item} />
                                                    <div className="min-w-0">
                                                        <div className="max-w-64 truncate font-medium">
                                                            {item.name}
                                                        </div>
                                                        <div className="text-xs text-muted-foreground">
                                                            {item.created_at}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <Badge
                                                    variant={
                                                        item.quantity > 0
                                                            ? 'secondary'
                                                            : 'destructive'
                                                    }
                                                >
                                                    {item.quantity}
                                                </Badge>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex items-center gap-3">
                                                    <BarcodePreview
                                                        value={item.barcode}
                                                    />
                                                    <span className="font-mono text-xs text-muted-foreground">
                                                        {item.barcode}
                                                    </span>
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                {formatAmount(
                                                    item.purchase_price,
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                {formatAmount(item.sale_price)}
                                            </td>
                                            <td className="px-4 py-3">
                                                {formatAmount(
                                                    item.quantity *
                                                        item.purchase_price,
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex justify-end gap-2">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="icon"
                                                        onClick={() =>
                                                            openOperation(
                                                                item,
                                                                'receipt',
                                                            )
                                                        }
                                                        aria-label="Оприходовать"
                                                    >
                                                        <Plus className="size-4" />
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="icon"
                                                        onClick={() =>
                                                            openOperation(
                                                                item,
                                                                'write_off',
                                                            )
                                                        }
                                                        aria-label="Списать"
                                                    >
                                                        <Minus className="size-4" />
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="icon"
                                                        onClick={() =>
                                                            printBarcode(item)
                                                        }
                                                        aria-label="Распечатать штрихкод"
                                                    >
                                                        <Printer className="size-4" />
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="icon"
                                                        onClick={() =>
                                                            openEdit(item)
                                                        }
                                                        aria-label="Редактировать"
                                                    >
                                                        <Pencil className="size-4" />
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <section className="rounded-lg border bg-card">
                    <div className="border-b p-4">
                        <h2 className="text-lg font-semibold">
                            Последние движения
                        </h2>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[720px] text-sm">
                            <thead className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Дата</th>
                                    <th className="px-4 py-3">Тип</th>
                                    <th className="px-4 py-3">Товар</th>
                                    <th className="px-4 py-3">Штрихкод</th>
                                    <th className="px-4 py-3">Количество</th>
                                    <th className="px-4 py-3">Комментарий</th>
                                </tr>
                            </thead>
                            <tbody>
                                {movements.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-8 text-center text-muted-foreground"
                                        >
                                            Движений пока нет
                                        </td>
                                    </tr>
                                )}

                                {movements.map((movement) => (
                                    <tr
                                        key={movement.id}
                                        className="border-b last:border-0"
                                    >
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {movement.created_at}
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge
                                                variant={
                                                    movement.type === 'receipt'
                                                        ? 'secondary'
                                                        : 'destructive'
                                                }
                                            >
                                                {movement.type === 'receipt'
                                                    ? 'Приход'
                                                    : 'Списание'}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3 font-medium">
                                            {movement.item_name}
                                        </td>
                                        <td className="px-4 py-3 font-mono text-xs text-muted-foreground">
                                            {movement.barcode}
                                        </td>
                                        <td className="px-4 py-3">
                                            {movement.quantity}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {movement.comment}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <Dialog
                open={operation !== null}
                onOpenChange={(isOpen) => {
                    if (!isOpen) {
                        setOperation(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{operationTitle}</DialogTitle>
                    </DialogHeader>

                    {operation && (
                        <form
                            className="space-y-4"
                            onSubmit={handleOperationSubmit}
                        >
                            <div className="rounded-md border bg-muted/30 p-3">
                                <div className="font-medium">
                                    {operation.item.name}
                                </div>
                                <div className="mt-1 font-mono text-xs text-muted-foreground">
                                    {operation.item.barcode}
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="movement_quantity">
                                    Количество
                                </Label>
                                <Input
                                    id="movement_quantity"
                                    type="number"
                                    min="1"
                                    max={
                                        operation.type === 'write_off'
                                            ? operation.item.quantity
                                            : undefined
                                    }
                                    step="1"
                                    value={operationForm.data.quantity}
                                    onChange={(event) =>
                                        operationForm.setData(
                                            'quantity',
                                            event.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError
                                    message={operationForm.errors.quantity}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="movement_comment">
                                    Комментарий
                                </Label>
                                <Input
                                    id="movement_comment"
                                    value={operationForm.data.comment}
                                    onChange={(event) =>
                                        operationForm.setData(
                                            'comment',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={operationForm.errors.comment}
                                />
                            </div>

                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setOperation(null)}
                                >
                                    Отмена
                                </Button>
                                <Button
                                    type="submit"
                                    variant={
                                        operation.type === 'write_off'
                                            ? 'destructive'
                                            : 'default'
                                    }
                                    disabled={operationForm.processing}
                                >
                                    {operation.type === 'receipt' ? (
                                        <Plus className="size-4" />
                                    ) : (
                                        <Minus className="size-4" />
                                    )}
                                    Провести
                                </Button>
                            </DialogFooter>
                        </form>
                    )}
                </DialogContent>
            </Dialog>

            <Dialog
                open={editItem !== null}
                onOpenChange={(isOpen) => {
                    if (!isOpen) {
                        setEditItem(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Редактировать товар</DialogTitle>
                    </DialogHeader>

                    {editItem && (
                        <form className="space-y-4" onSubmit={handleEditSubmit}>
                            <div className="grid gap-2">
                                <Label htmlFor="edit_name">Наименование</Label>
                                <Input
                                    id="edit_name"
                                    value={editForm.data.name}
                                    onChange={(event) =>
                                        editForm.setData(
                                            'name',
                                            event.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError message={editForm.errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="edit_barcode">Штрихкод</Label>
                                <div className="flex gap-2">
                                    <Input
                                        id="edit_barcode"
                                        value={editForm.data.barcode}
                                        onChange={(event) =>
                                            editForm.setData(
                                                'barcode',
                                                event.target.value,
                                            )
                                        }
                                        inputMode="numeric"
                                        maxLength={13}
                                        required
                                    />
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        onClick={() =>
                                            editForm.setData(
                                                'barcode',
                                                generateEan13(),
                                            )
                                        }
                                        aria-label="Сгенерировать штрихкод"
                                    >
                                        <Barcode className="size-4" />
                                    </Button>
                                </div>
                                <InputError message={editForm.errors.barcode} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="edit_image">Картинка</Label>
                                <div className="flex items-center gap-3">
                                    <ProductImage item={editItem} />
                                    <Input
                                        id="edit_image"
                                        type="file"
                                        accept="image/*"
                                        onChange={(event) =>
                                            editForm.setData(
                                                'image',
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                </div>
                                {editForm.data.image && (
                                    <div className="text-xs text-muted-foreground">
                                        {editForm.data.image.name}
                                    </div>
                                )}
                                <InputError message={editForm.errors.image} />
                            </div>

                            {editItem.image_url && (
                                <div className="flex items-center gap-2 rounded-md border p-3">
                                    <Checkbox
                                        id="remove_image"
                                        checked={editForm.data.remove_image}
                                        onCheckedChange={(checked) =>
                                            editForm.setData(
                                                'remove_image',
                                                checked === true,
                                            )
                                        }
                                    />
                                    <Label
                                        htmlFor="remove_image"
                                        className="font-normal"
                                    >
                                        Удалить текущую картинку
                                    </Label>
                                </div>
                            )}

                            <div className="grid grid-cols-2 gap-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="edit_purchase_price">
                                        Цена закупки
                                    </Label>
                                    <Input
                                        id="edit_purchase_price"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        value={editForm.data.purchase_price}
                                        onChange={(event) =>
                                            editForm.setData(
                                                'purchase_price',
                                                event.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <InputError
                                        message={editForm.errors.purchase_price}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="edit_sale_price">
                                        Цена продажи
                                    </Label>
                                    <Input
                                        id="edit_sale_price"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        value={editForm.data.sale_price}
                                        onChange={(event) =>
                                            editForm.setData(
                                                'sale_price',
                                                event.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <InputError
                                        message={editForm.errors.sale_price}
                                    />
                                </div>
                            </div>

                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setEditItem(null)}
                                >
                                    Отмена
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={editForm.processing}
                                >
                                    <Pencil className="size-4" />
                                    Сохранить
                                </Button>
                            </DialogFooter>
                        </form>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

WarehouseIndex.layout = {
    breadcrumbs: [
        {
            title: 'Склад',
            href: '/warehouse',
        },
    ],
};
