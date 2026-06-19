import { Head } from '@inertiajs/react';
import {
    Banknote,
    ChartNoAxesColumn,
    CreditCard,
    ReceiptText,
    ShoppingCart,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';

type PaymentMethod = 'cash' | 'card';

type SalesSummary = {
    sales_count: number;
    items_quantity: number;
    cash_amount: number;
    card_amount: number;
    total_amount: number;
};

type ReportSale = {
    id: number;
    number: string;
    cashier_name: string | null;
    payment_method: PaymentMethod;
    total_amount: number;
    paid_amount: number;
    change_amount: number;
    items_quantity: number;
    created_at: string | null;
    shift: {
        id: number;
        opened_at: string;
        closed_at: string | null;
    } | null;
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

export default function SalesReport({
    summary,
    sales,
}: {
    summary: SalesSummary;
    sales: ReportSale[];
}) {
    return (
        <>
            <Head title="Отчет продаж" />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-hidden p-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-normal">
                        Отчет продаж
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Прошлые продажи вне текущей открытой смены
                    </p>
                </div>

                <div className="grid gap-3 md:grid-cols-5">
                    <div className="rounded-lg border bg-card p-4">
                        <div className="flex items-center gap-2 text-sm text-muted-foreground">
                            <ReceiptText className="size-4" />
                            Чеков
                        </div>
                        <div className="mt-2 text-2xl font-semibold">
                            {summary.sales_count}
                        </div>
                    </div>
                    <div className="rounded-lg border bg-card p-4">
                        <div className="flex items-center gap-2 text-sm text-muted-foreground">
                            <ShoppingCart className="size-4" />
                            Товаров
                        </div>
                        <div className="mt-2 text-2xl font-semibold">
                            {summary.items_quantity}
                        </div>
                    </div>
                    <div className="rounded-lg border bg-card p-4">
                        <div className="flex items-center gap-2 text-sm text-muted-foreground">
                            <Banknote className="size-4" />
                            Наличные
                        </div>
                        <div className="mt-2 text-2xl font-semibold">
                            {formatAmount(summary.cash_amount)}
                        </div>
                    </div>
                    <div className="rounded-lg border bg-card p-4">
                        <div className="flex items-center gap-2 text-sm text-muted-foreground">
                            <CreditCard className="size-4" />
                            Карта
                        </div>
                        <div className="mt-2 text-2xl font-semibold">
                            {formatAmount(summary.card_amount)}
                        </div>
                    </div>
                    <div className="rounded-lg border bg-card p-4">
                        <div className="flex items-center gap-2 text-sm text-muted-foreground">
                            <ChartNoAxesColumn className="size-4" />
                            Итого
                        </div>
                        <div className="mt-2 text-2xl font-semibold">
                            {formatAmount(summary.total_amount)}
                        </div>
                    </div>
                </div>

                <section className="rounded-lg border bg-card">
                    <div className="border-b p-4">
                        <h2 className="text-lg font-semibold">Продажи</h2>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[920px] text-sm">
                            <thead className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Дата</th>
                                    <th className="px-4 py-3">Чек</th>
                                    <th className="px-4 py-3">Смена</th>
                                    <th className="px-4 py-3">Кассир</th>
                                    <th className="px-4 py-3">Оплата</th>
                                    <th className="px-4 py-3">Товаров</th>
                                    <th className="px-4 py-3 text-right">
                                        Внесено
                                    </th>
                                    <th className="px-4 py-3 text-right">
                                        Сдача
                                    </th>
                                    <th className="px-4 py-3 text-right">
                                        Сумма
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {sales.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={9}
                                            className="px-4 py-8 text-center text-muted-foreground"
                                        >
                                            Прошлых продаж пока нет
                                        </td>
                                    </tr>
                                )}

                                {sales.map((sale) => (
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
                                            {sale.shift ? (
                                                <div>
                                                    <div>
                                                        Смена #{sale.shift.id}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {sale.shift.closed_at
                                                            ? `Закрыта ${sale.shift.closed_at}`
                                                            : `Открыта ${sale.shift.opened_at}`}
                                                    </div>
                                                </div>
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    Без смены
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            {sale.cashier_name ?? 'Не указан'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge variant="secondary">
                                                {paymentLabel(
                                                    sale.payment_method,
                                                )}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3">
                                            {sale.items_quantity}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {formatAmount(sale.paid_amount)}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {formatAmount(sale.change_amount)}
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
            </div>
        </>
    );
}

SalesReport.layout = {
    breadcrumbs: [
        {
            title: 'Отчет продаж',
            href: '/reports/sales',
        },
    ],
};
