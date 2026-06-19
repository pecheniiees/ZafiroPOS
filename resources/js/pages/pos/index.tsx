import { Head, useForm, usePage } from '@inertiajs/react';
import {
    Banknote,
    Barcode,
    CreditCard,
    ImageIcon,
    Minus,
    Plus,
    Printer,
    Search,
    ShoppingCart,
    Trash2,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useEffect, useMemo, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Product = {
    id: number;
    name: string;
    barcode: string;
    image_url: string | null;
    quantity: number;
    sale_price: number;
};

type CartLine = {
    product: Product;
    quantity: number;
};

type RecentSale = {
    id: number;
    number: string;
    payment_method: PaymentMethod;
    total_amount: number;
    items_quantity: number;
    created_at: string | null;
};

type PosShiftSummary = {
    id: number;
    opened_at: string;
    closed_at: string | null;
    opening_cash_amount: number;
    cash_sales_amount: number;
    card_sales_amount: number;
    total_sales_amount: number;
    sales_count: number;
    expected_cash_amount: number;
    closing_cash_amount: number | null;
    difference_amount: number | null;
};

type SaleReceiptItem = {
    name: string;
    barcode: string;
    quantity: number;
    unit_price: number;
    total_price: number;
};

type SaleReceipt = {
    id: number;
    number: string;
    payment_method: PaymentMethod;
    total_amount: number;
    paid_amount: number;
    change_amount: number;
    created_at: string | null;
    items: SaleReceiptItem[];
};

type SalePayloadItem = {
    id: number;
    quantity: number;
};

type PaymentMethod = 'cash' | 'card';

type ShiftReportType = 'X' | 'Z';

type PageProps = {
    flash?: {
        sale?: SaleReceipt | null;
        shiftClosed?: PosShiftSummary | null;
    };
};

const amountFormatter = new Intl.NumberFormat('ru-RU', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

function formatAmount(value: number): string {
    return amountFormatter.format(value);
}

function paymentLabel(paymentMethod: PaymentMethod): string {
    return paymentMethod === 'cash' ? 'Наличные' : 'Карта';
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

function ProductImage({ product }: { product: Product }) {
    if (product.image_url) {
        return (
            <img
                src={product.image_url}
                alt={product.name}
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

function printSaleReceipt(sale: SaleReceipt): void {
    const printWindow = window.open('', '_blank', 'width=420,height=640');

    if (!printWindow) {
        return;
    }

    const rows = sale.items
        .map(
            (item) => `<tr>
<td>
<div class="name">${escapeHtml(item.name)}</div>
<div class="barcode">${escapeHtml(item.barcode)}</div>
</td>
<td class="qty">${item.quantity}</td>
<td class="money">${formatAmount(item.unit_price)}</td>
<td class="money">${formatAmount(item.total_price)}</td>
</tr>`,
        )
        .join('');

    printWindow.document.write(`<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8" />
<title>${escapeHtml(sale.number)}</title>
<style>
@page { size: 80mm auto; margin: 4mm; }
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; color: #000; background: #fff; font-size: 12px; }
.receipt { width: 72mm; }
.center { text-align: center; }
.title { font-size: 16px; font-weight: 700; }
.meta { margin-top: 2mm; color: #222; }
table { width: 100%; border-collapse: collapse; margin-top: 4mm; }
th { border-bottom: 1px solid #000; padding: 2mm 0; text-align: left; font-size: 10px; }
td { border-bottom: 1px dotted #999; padding: 2mm 0; vertical-align: top; }
.name { font-weight: 700; }
.barcode { margin-top: 1mm; font-family: monospace; font-size: 10px; color: #333; }
.qty { text-align: center; white-space: nowrap; }
.money { text-align: right; white-space: nowrap; }
.totals { margin-top: 4mm; border-top: 1px solid #000; padding-top: 2mm; }
.line { display: flex; justify-content: space-between; gap: 4mm; margin: 1mm 0; }
.thanks { margin-top: 5mm; text-align: center; font-weight: 700; }
</style>
</head>
<body>
<div class="receipt">
<div class="center">
<div class="title">Чек продажи</div>
<div class="meta">${escapeHtml(sale.number)}</div>
<div class="meta">${escapeHtml(sale.created_at ?? '')}</div>
</div>
<table>
<thead>
<tr>
<th>Товар</th>
<th class="qty">Кол.</th>
<th class="money">Цена</th>
<th class="money">Сумма</th>
</tr>
</thead>
<tbody>${rows}</tbody>
</table>
<div class="totals">
<div class="line"><span>Итого</span><strong>${formatAmount(sale.total_amount)}</strong></div>
<div class="line"><span>Оплата</span><span>${escapeHtml(paymentLabel(sale.payment_method))}</span></div>
<div class="line"><span>Внесено</span><span>${formatAmount(sale.paid_amount)}</span></div>
<div class="line"><span>Сдача</span><strong>${formatAmount(sale.change_amount)}</strong></div>
</div>
<div class="thanks">Спасибо за покупку</div>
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

function printShiftReport(type: ShiftReportType, shift: PosShiftSummary): void {
    const printWindow = window.open('', '_blank', 'width=420,height=640');

    if (!printWindow) {
        return;
    }

    const title = `${type}-отчет`;
    const closedAt = type === 'Z' ? (shift.closed_at ?? '') : 'Смена открыта';
    const closingRows =
        type === 'Z'
            ? `<div class="line"><span>Наличные в кассе</span><strong>${formatAmount(shift.closing_cash_amount ?? 0)}</strong></div>
<div class="line"><span>Разница</span><strong>${formatAmount(shift.difference_amount ?? 0)}</strong></div>`
            : '';

    printWindow.document.write(`<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8" />
<title>${escapeHtml(title)} #${shift.id}</title>
<style>
@page { size: 80mm auto; margin: 4mm; }
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; color: #000; background: #fff; font-size: 12px; }
.receipt { width: 72mm; }
.center { text-align: center; }
.title { font-size: 18px; font-weight: 700; letter-spacing: 0; }
.meta { margin-top: 2mm; color: #222; }
.section { margin-top: 4mm; border-top: 1px solid #000; padding-top: 2mm; }
.line { display: flex; justify-content: space-between; gap: 4mm; margin: 1.5mm 0; }
.line span:first-child { color: #111; }
.total { border-top: 1px solid #000; padding-top: 2mm; font-size: 14px; }
</style>
</head>
<body>
<div class="receipt">
<div class="center">
<div class="title">${escapeHtml(title)}</div>
<div class="meta">Смена #${shift.id}</div>
<div class="meta">Печать: ${escapeHtml(new Date().toLocaleString('ru-RU'))}</div>
</div>
<div class="section">
<div class="line"><span>Открыта</span><span>${escapeHtml(shift.opened_at)}</span></div>
<div class="line"><span>Закрыта</span><span>${escapeHtml(closedAt)}</span></div>
</div>
<div class="section">
<div class="line"><span>Наличные на начало</span><strong>${formatAmount(shift.opening_cash_amount)}</strong></div>
<div class="line"><span>Продаж</span><strong>${shift.sales_count}</strong></div>
<div class="line"><span>Наличные продажи</span><strong>${formatAmount(shift.cash_sales_amount)}</strong></div>
<div class="line"><span>Карта</span><strong>${formatAmount(shift.card_sales_amount)}</strong></div>
<div class="line total"><span>Выручка</span><strong>${formatAmount(shift.total_sales_amount)}</strong></div>
</div>
<div class="section">
<div class="line"><span>Ожидается в кассе</span><strong>${formatAmount(shift.expected_cash_amount)}</strong></div>
${closingRows}
</div>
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

export default function PosIndex({
    currentShift,
    products,
    recentSales,
    recentShifts,
}: {
    currentShift: PosShiftSummary | null;
    products: Product[];
    recentSales: RecentSale[];
    recentShifts: PosShiftSummary[];
}) {
    const { flash } = usePage<PageProps>().props;
    const searchInputRef = useRef<HTMLInputElement>(null);
    const lastPrintedSaleId = useRef<number | null>(null);
    const lastPrintedShiftId = useRef<number | null>(null);
    const [query, setQuery] = useState('');
    const [cart, setCart] = useState<CartLine[]>([]);
    const [scanMessage, setScanMessage] = useState<string | null>(null);

    const saleForm = useForm<{
        payment_method: PaymentMethod;
        paid_amount: string;
        items: SalePayloadItem[];
    }>({
        payment_method: 'cash',
        paid_amount: '',
        items: [],
    });
    const openShiftForm = useForm({
        opening_cash_amount: '0',
    });
    const closeShiftForm = useForm<{
        closing_cash_amount: string;
        comment: string;
    }>({
        closing_cash_amount: '',
        comment: '',
    });
    const closedShift = flash?.shiftClosed ?? null;

    useEffect(() => {
        if (!flash?.sale || flash.sale.id === lastPrintedSaleId.current) {
            return;
        }

        lastPrintedSaleId.current = flash.sale.id;
        printSaleReceipt(flash.sale);
    }, [flash?.sale]);

    useEffect(() => {
        if (!closedShift || closedShift.id === lastPrintedShiftId.current) {
            return;
        }

        lastPrintedShiftId.current = closedShift.id;
        printShiftReport('Z', closedShift);
    }, [closedShift]);

    const filteredProducts = useMemo(() => {
        const needle = query.trim().toLowerCase();

        if (!needle) {
            return products;
        }

        return products.filter(
            (product) =>
                product.name.toLowerCase().includes(needle) ||
                product.barcode.includes(needle),
        );
    }, [products, query]);

    const subtotal = useMemo(
        () =>
            cart.reduce(
                (total, line) =>
                    total + line.quantity * line.product.sale_price,
                0,
            ),
        [cart],
    );

    const cartQuantity = useMemo(
        () => cart.reduce((total, line) => total + line.quantity, 0),
        [cart],
    );

    const paidAmount = Number(saleForm.data.paid_amount || 0);
    const remainingAmount =
        saleForm.data.payment_method === 'cash'
            ? Math.max(0, subtotal - paidAmount)
            : 0;
    const changeAmount =
        saleForm.data.payment_method === 'cash'
            ? Math.max(0, paidAmount - subtotal)
            : 0;
    const canSubmit =
        currentShift !== null &&
        cart.length > 0 &&
        !saleForm.processing &&
        (saleForm.data.payment_method === 'card' || paidAmount >= subtotal);

    const addProduct = (product: Product, quantity = 1) => {
        setScanMessage(null);

        if (!currentShift) {
            setScanMessage('Откройте смену перед продажей.');

            return;
        }

        setCart((currentCart) => {
            const existingLine = currentCart.find(
                (line) => line.product.id === product.id,
            );
            const currentQuantity = existingLine?.quantity ?? 0;

            if (currentQuantity + quantity > product.quantity) {
                setScanMessage(`Недостаточно остатка: ${product.name}`);

                return currentCart;
            }

            if (existingLine) {
                return currentCart.map((line) =>
                    line.product.id === product.id
                        ? { ...line, quantity: line.quantity + quantity }
                        : line,
                );
            }

            return [...currentCart, { product, quantity }];
        });

        searchInputRef.current?.focus();
    };

    const removeProduct = (productId: number) => {
        setCart((currentCart) =>
            currentCart.filter((line) => line.product.id !== productId),
        );
    };

    const setProductQuantity = (product: Product, quantity: number) => {
        if (quantity <= 0) {
            removeProduct(product.id);

            return;
        }

        setCart((currentCart) =>
            currentCart.map((line) =>
                line.product.id === product.id
                    ? {
                          ...line,
                          quantity: Math.min(quantity, product.quantity),
                      }
                    : line,
            ),
        );
    };

    const handleSearchSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        const needle = query.trim();

        if (!currentShift) {
            setScanMessage('Откройте смену перед продажей.');

            return;
        }

        if (!needle) {
            return;
        }

        const exactBarcode = products.find(
            (product) => product.barcode === needle,
        );
        const product = exactBarcode ?? filteredProducts[0];

        if (!product) {
            setScanMessage('Товар не найден.');

            return;
        }

        addProduct(product);
        setQuery('');
    };

    const handleSaleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        saleForm.transform((data) => ({
            ...data,
            paid_amount:
                data.payment_method === 'cash'
                    ? data.paid_amount
                    : subtotal.toFixed(2),
            items: cart.map((line) => ({
                id: line.product.id,
                quantity: line.quantity,
            })),
        }));

        saleForm.post('/pos/sales', {
            preserveScroll: true,
            onSuccess: () => {
                setCart([]);
                setQuery('');
                setScanMessage(null);
                saleForm.setData({
                    payment_method: 'cash',
                    paid_amount: '',
                    items: [],
                });
            },
        });
    };

    const handleOpenShiftSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        openShiftForm.post('/pos/shifts', {
            preserveScroll: true,
            onSuccess: () =>
                openShiftForm.setData({
                    opening_cash_amount: '0',
                }),
        });
    };

    const handleCloseShiftSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!currentShift) {
            return;
        }

        closeShiftForm.patch(`/pos/shifts/${currentShift.id}/close`, {
            preserveScroll: true,
            onSuccess: () => {
                setCart([]);
                setScanMessage(null);
                closeShiftForm.setData({
                    closing_cash_amount: '',
                    comment: '',
                });
            },
        });
    };

    return (
        <>
            <Head title="Касса" />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-hidden p-4">
                <div className="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-normal">
                            Касса
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Продажа товаров со склада
                        </p>
                    </div>

                    <div className="flex items-center gap-2 rounded-lg border bg-card px-3 py-2">
                        <ShoppingCart className="size-5 text-muted-foreground" />
                        <div>
                            <div className="text-xs text-muted-foreground">
                                Позиций в чеке
                            </div>
                            <div className="font-semibold">{cartQuantity}</div>
                        </div>
                    </div>
                </div>

                {closedShift && (
                    <div className="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-900 dark:border-green-900/40 dark:bg-green-950/30 dark:text-green-100">
                        <div className="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                            <div>
                                <div className="font-semibold">
                                    Смена закрыта
                                </div>
                                <div className="mt-2 grid gap-2 md:grid-cols-4">
                                    <div>
                                        Выручка:{' '}
                                        {formatAmount(
                                            closedShift.total_sales_amount,
                                        )}
                                    </div>
                                    <div>
                                        Наличные:{' '}
                                        {formatAmount(
                                            closedShift.cash_sales_amount,
                                        )}
                                    </div>
                                    <div>
                                        Карта:{' '}
                                        {formatAmount(
                                            closedShift.card_sales_amount,
                                        )}
                                    </div>
                                    <div>
                                        Разница:{' '}
                                        {formatAmount(
                                            closedShift.difference_amount ?? 0,
                                        )}
                                    </div>
                                </div>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() =>
                                    printShiftReport('Z', closedShift)
                                }
                            >
                                <Printer className="size-4" />
                                Z-отчет
                            </Button>
                        </div>
                    </div>
                )}

                <section className="rounded-lg border bg-card p-4">
                    {currentShift ? (
                        <div className="grid gap-4 xl:grid-cols-[minmax(0,1fr)_420px]">
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <Badge variant="secondary">
                                        Смена открыта
                                    </Badge>
                                    <div className="text-sm text-muted-foreground">
                                        Открыта {currentShift.opened_at}
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            printShiftReport('X', currentShift)
                                        }
                                    >
                                        <Printer className="size-4" />
                                        X-отчет
                                    </Button>
                                </div>

                                <div className="mt-4 grid gap-3 md:grid-cols-5">
                                    <div className="rounded-md border bg-background p-3">
                                        <div className="text-xs text-muted-foreground">
                                            На начало
                                        </div>
                                        <div className="mt-1 font-semibold">
                                            {formatAmount(
                                                currentShift.opening_cash_amount,
                                            )}
                                        </div>
                                    </div>
                                    <div className="rounded-md border bg-background p-3">
                                        <div className="text-xs text-muted-foreground">
                                            Наличные
                                        </div>
                                        <div className="mt-1 font-semibold">
                                            {formatAmount(
                                                currentShift.cash_sales_amount,
                                            )}
                                        </div>
                                    </div>
                                    <div className="rounded-md border bg-background p-3">
                                        <div className="text-xs text-muted-foreground">
                                            Карта
                                        </div>
                                        <div className="mt-1 font-semibold">
                                            {formatAmount(
                                                currentShift.card_sales_amount,
                                            )}
                                        </div>
                                    </div>
                                    <div className="rounded-md border bg-background p-3">
                                        <div className="text-xs text-muted-foreground">
                                            Продаж
                                        </div>
                                        <div className="mt-1 font-semibold">
                                            {currentShift.sales_count}
                                        </div>
                                    </div>
                                    <div className="rounded-md border bg-background p-3">
                                        <div className="text-xs text-muted-foreground">
                                            Ожидается в кассе
                                        </div>
                                        <div className="mt-1 font-semibold">
                                            {formatAmount(
                                                currentShift.expected_cash_amount,
                                            )}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <form
                                className="grid gap-3 rounded-lg border bg-background p-3"
                                onSubmit={handleCloseShiftSubmit}
                            >
                                <div className="font-medium">
                                    Закрытие смены
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="closing_cash_amount">
                                        Наличные в кассе
                                    </Label>
                                    <Input
                                        id="closing_cash_amount"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        value={
                                            closeShiftForm.data
                                                .closing_cash_amount
                                        }
                                        onChange={(event) =>
                                            closeShiftForm.setData(
                                                'closing_cash_amount',
                                                event.target.value,
                                            )
                                        }
                                        placeholder={formatAmount(
                                            currentShift.expected_cash_amount,
                                        )}
                                    />
                                    <InputError
                                        message={
                                            closeShiftForm.errors
                                                .closing_cash_amount
                                        }
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="shift_comment">
                                        Комментарий
                                    </Label>
                                    <Input
                                        id="shift_comment"
                                        value={closeShiftForm.data.comment}
                                        onChange={(event) =>
                                            closeShiftForm.setData(
                                                'comment',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={closeShiftForm.errors.comment}
                                    />
                                </div>
                                <Button
                                    type="submit"
                                    variant="outline"
                                    disabled={closeShiftForm.processing}
                                >
                                    <Printer className="size-4" />
                                    Закрыть и Z-отчет
                                </Button>
                            </form>
                        </div>
                    ) : (
                        <form
                            className="grid gap-3 md:grid-cols-[minmax(0,1fr)_220px_auto]"
                            onSubmit={handleOpenShiftSubmit}
                        >
                            <div>
                                <div className="font-semibold">
                                    Смена не открыта
                                </div>
                                <div className="text-sm text-muted-foreground">
                                    Откройте смену, чтобы проводить продажи.
                                </div>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="opening_cash_amount">
                                    Наличные на начало
                                </Label>
                                <Input
                                    id="opening_cash_amount"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={
                                        openShiftForm.data.opening_cash_amount
                                    }
                                    onChange={(event) =>
                                        openShiftForm.setData(
                                            'opening_cash_amount',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={
                                        openShiftForm.errors.opening_cash_amount
                                    }
                                />
                            </div>
                            <div className="flex items-end">
                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={openShiftForm.processing}
                                >
                                    Открыть смену
                                </Button>
                            </div>
                        </form>
                    )}
                </section>

                <div className="grid gap-4 xl:grid-cols-[minmax(0,1fr)_420px]">
                    <section className="min-w-0 rounded-lg border bg-card">
                        <div className="border-b p-4">
                            <form
                                className="flex flex-col gap-2 md:flex-row"
                                onSubmit={handleSearchSubmit}
                            >
                                <div className="relative min-w-0 flex-1">
                                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                    <Input
                                        ref={searchInputRef}
                                        value={query}
                                        onChange={(event) =>
                                            setQuery(event.target.value)
                                        }
                                        className="pl-9"
                                        placeholder="Штрихкод или название"
                                        autoFocus
                                    />
                                </div>
                                <Button type="submit" disabled={!currentShift}>
                                    <Barcode className="size-4" />
                                    Добавить
                                </Button>
                            </form>
                            {scanMessage && (
                                <div className="mt-2 text-sm text-destructive">
                                    {scanMessage}
                                </div>
                            )}
                        </div>

                        <div className="grid max-h-[640px] gap-3 overflow-y-auto p-4 sm:grid-cols-2 2xl:grid-cols-3">
                            {filteredProducts.length === 0 && (
                                <div className="col-span-full rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                                    Товары не найдены
                                </div>
                            )}

                            {filteredProducts.map((product) => (
                                <button
                                    key={product.id}
                                    type="button"
                                    onClick={() => addProduct(product)}
                                    disabled={!currentShift}
                                    className="flex min-h-28 gap-3 rounded-lg border bg-background p-3 text-left transition hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <ProductImage product={product} />
                                    <div className="min-w-0 flex-1">
                                        <div className="line-clamp-2 font-medium">
                                            {product.name}
                                        </div>
                                        <div className="mt-1 font-mono text-xs text-muted-foreground">
                                            {product.barcode}
                                        </div>
                                        <div className="mt-3 flex items-center justify-between gap-2">
                                            <Badge variant="secondary">
                                                {product.quantity} шт.
                                            </Badge>
                                            <div className="font-semibold">
                                                {formatAmount(
                                                    product.sale_price,
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                </button>
                            ))}
                        </div>
                    </section>

                    <form
                        className="flex min-h-[640px] flex-col rounded-lg border bg-card"
                        onSubmit={handleSaleSubmit}
                    >
                        <div className="flex items-center justify-between border-b p-4">
                            <h2 className="text-lg font-semibold">Чек</h2>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => setCart([])}
                                disabled={cart.length === 0}
                            >
                                <Trash2 className="size-4" />
                                Очистить
                            </Button>
                        </div>

                        <div className="min-h-0 flex-1 overflow-y-auto p-4">
                            {cart.length === 0 && (
                                <div className="flex h-full min-h-52 items-center justify-center rounded-lg border border-dashed text-center text-sm text-muted-foreground">
                                    Чек пуст
                                </div>
                            )}

                            <div className="space-y-3">
                                {cart.map((line) => (
                                    <div
                                        key={line.product.id}
                                        className="rounded-lg border p-3"
                                    >
                                        <div className="flex gap-3">
                                            <ProductImage
                                                product={line.product}
                                            />
                                            <div className="min-w-0 flex-1">
                                                <div className="truncate font-medium">
                                                    {line.product.name}
                                                </div>
                                                <div className="font-mono text-xs text-muted-foreground">
                                                    {line.product.barcode}
                                                </div>
                                                <div className="mt-2 font-semibold">
                                                    {formatAmount(
                                                        line.product.sale_price,
                                                    )}
                                                </div>
                                            </div>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                onClick={() =>
                                                    removeProduct(
                                                        line.product.id,
                                                    )
                                                }
                                                aria-label="Удалить из чека"
                                            >
                                                <Trash2 className="size-4" />
                                            </Button>
                                        </div>

                                        <div className="mt-3 flex items-center justify-between gap-3">
                                            <div className="flex items-center gap-2">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="icon"
                                                    onClick={() =>
                                                        setProductQuantity(
                                                            line.product,
                                                            line.quantity - 1,
                                                        )
                                                    }
                                                    aria-label="Уменьшить количество"
                                                >
                                                    <Minus className="size-4" />
                                                </Button>
                                                <Input
                                                    value={line.quantity}
                                                    type="number"
                                                    min="1"
                                                    max={line.product.quantity}
                                                    step="1"
                                                    onChange={(event) =>
                                                        setProductQuantity(
                                                            line.product,
                                                            Number(
                                                                event.target
                                                                    .value,
                                                            ),
                                                        )
                                                    }
                                                    className="w-20 text-center"
                                                />
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="icon"
                                                    onClick={() =>
                                                        addProduct(line.product)
                                                    }
                                                    disabled={
                                                        line.quantity >=
                                                        line.product.quantity
                                                    }
                                                    aria-label="Увеличить количество"
                                                >
                                                    <Plus className="size-4" />
                                                </Button>
                                            </div>

                                            <div className="text-right font-semibold">
                                                {formatAmount(
                                                    line.quantity *
                                                        line.product.sale_price,
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                ))}
                            </div>

                            <InputError
                                className="mt-3"
                                message={saleForm.errors.items}
                            />
                            <InputError
                                className="mt-2"
                                message={
                                    (
                                        saleForm.errors as Partial<
                                            Record<string, string>
                                        >
                                    ).shift
                                }
                            />
                        </div>

                        <div className="space-y-4 border-t p-4">
                            <div className="grid grid-cols-2 gap-2">
                                <Button
                                    type="button"
                                    variant={
                                        saleForm.data.payment_method === 'cash'
                                            ? 'default'
                                            : 'outline'
                                    }
                                    onClick={() =>
                                        saleForm.setData(
                                            'payment_method',
                                            'cash',
                                        )
                                    }
                                >
                                    <Banknote className="size-4" />
                                    Наличные
                                </Button>
                                <Button
                                    type="button"
                                    variant={
                                        saleForm.data.payment_method === 'card'
                                            ? 'default'
                                            : 'outline'
                                    }
                                    onClick={() =>
                                        saleForm.setData(
                                            'payment_method',
                                            'card',
                                        )
                                    }
                                >
                                    <CreditCard className="size-4" />
                                    Карта
                                </Button>
                            </div>

                            {saleForm.data.payment_method === 'cash' && (
                                <div className="grid gap-2">
                                    <Label htmlFor="paid_amount">
                                        Получено
                                    </Label>
                                    <Input
                                        id="paid_amount"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        value={saleForm.data.paid_amount}
                                        onChange={(event) =>
                                            saleForm.setData(
                                                'paid_amount',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={saleForm.errors.paid_amount}
                                    />
                                </div>
                            )}

                            <div className="space-y-2 rounded-lg border bg-muted/30 p-3">
                                <div className="flex justify-between text-sm">
                                    <span className="text-muted-foreground">
                                        Итого
                                    </span>
                                    <span className="font-semibold">
                                        {formatAmount(subtotal)}
                                    </span>
                                </div>
                                <div className="flex justify-between text-sm">
                                    <span className="text-muted-foreground">
                                        К оплате
                                    </span>
                                    <span className="font-semibold">
                                        {formatAmount(subtotal)}
                                    </span>
                                </div>
                                {saleForm.data.payment_method === 'cash' && (
                                    <>
                                        <div className="flex justify-between text-sm">
                                            <span className="text-muted-foreground">
                                                Осталось
                                            </span>
                                            <span>
                                                {formatAmount(remainingAmount)}
                                            </span>
                                        </div>
                                        <div className="flex justify-between text-sm">
                                            <span className="text-muted-foreground">
                                                Сдача
                                            </span>
                                            <span className="font-semibold">
                                                {formatAmount(changeAmount)}
                                            </span>
                                        </div>
                                    </>
                                )}
                            </div>

                            <Button
                                type="submit"
                                className="h-11 w-full"
                                disabled={!canSubmit}
                            >
                                <Printer className="size-4" />
                                Провести продажу
                            </Button>
                        </div>
                    </form>
                </div>

                <section className="rounded-lg border bg-card">
                    <div className="border-b p-4">
                        <h2 className="text-lg font-semibold">
                            Продажи текущей смены
                        </h2>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[640px] text-sm">
                            <thead className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Дата</th>
                                    <th className="px-4 py-3">Чек</th>
                                    <th className="px-4 py-3">Оплата</th>
                                    <th className="px-4 py-3">Товаров</th>
                                    <th className="px-4 py-3 text-right">
                                        Сумма
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {recentSales.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-8 text-center text-muted-foreground"
                                        >
                                            В текущей смене продаж пока нет
                                        </td>
                                    </tr>
                                )}

                                {recentSales.map((sale) => (
                                    <tr
                                        key={sale.id}
                                        className="border-b last:border-0"
                                    >
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {sale.created_at}
                                        </td>
                                        <td className="px-4 py-3 font-medium">
                                            {sale.number}
                                        </td>
                                        <td className="px-4 py-3">
                                            {paymentLabel(sale.payment_method)}
                                        </td>
                                        <td className="px-4 py-3">
                                            {sale.items_quantity}
                                        </td>
                                        <td className="px-4 py-3 text-right font-semibold">
                                            {formatAmount(sale.total_amount)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section className="rounded-lg border bg-card">
                    <div className="border-b p-4">
                        <h2 className="text-lg font-semibold">
                            Последние закрытые смены
                        </h2>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[920px] text-sm">
                            <thead className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Открыта</th>
                                    <th className="px-4 py-3">Закрыта</th>
                                    <th className="px-4 py-3">Продаж</th>
                                    <th className="px-4 py-3">Наличные</th>
                                    <th className="px-4 py-3">Карта</th>
                                    <th className="px-4 py-3">Ожидалось</th>
                                    <th className="px-4 py-3">В кассе</th>
                                    <th className="px-4 py-3 text-right">
                                        Разница
                                    </th>
                                    <th className="px-4 py-3 text-right">
                                        Отчет
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {recentShifts.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={9}
                                            className="px-4 py-8 text-center text-muted-foreground"
                                        >
                                            Закрытых смен пока нет
                                        </td>
                                    </tr>
                                )}

                                {recentShifts.map((shift) => (
                                    <tr
                                        key={shift.id}
                                        className="border-b last:border-0"
                                    >
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {shift.opened_at}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {shift.closed_at}
                                        </td>
                                        <td className="px-4 py-3">
                                            {shift.sales_count}
                                        </td>
                                        <td className="px-4 py-3">
                                            {formatAmount(
                                                shift.cash_sales_amount,
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            {formatAmount(
                                                shift.card_sales_amount,
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            {formatAmount(
                                                shift.expected_cash_amount,
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            {formatAmount(
                                                shift.closing_cash_amount ?? 0,
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-right font-semibold">
                                            {formatAmount(
                                                shift.difference_amount ?? 0,
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                onClick={() =>
                                                    printShiftReport('Z', shift)
                                                }
                                            >
                                                <Printer className="size-4" />Z
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </>
    );
}

PosIndex.layout = {
    breadcrumbs: [
        {
            title: 'Касса',
            href: '/pos',
        },
    ],
};
