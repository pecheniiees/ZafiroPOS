import { Head, Link } from '@inertiajs/react';
import {
    Banknote,
    ClipboardList,
    Package,
    ShoppingCart,
    TrendingUp,
    Zap,
} from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { dashboard } from '@/routes';
import * as pos from '@/routes/pos';
import * as reports from '@/routes/reports';
import * as warehouse from '@/routes/warehouse';

const amountFormatter = new Intl.NumberFormat('ru-RU', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

function formatAmount(value: number): string {
    return amountFormatter.format(value);
}

function paymentLabel(method: 'cash' | 'card') {
    return method === 'cash' ? 'Наличные' : 'Карта';
}

type DashboardProps = {
    summary: {
        total_sales: number;
        today_sales: number;
        revenue_today: number;
        products: number;
        active_shifts: number;
        low_stock_items: number;
    };
    recentSales: Array<{
        id: number;
        number: string;
        payment_method: 'cash' | 'card';
        total_amount: number;
        created_at: string | null;
    }>;
    lowStockItems: Array<{
        id: number;
        name: string;
        quantity: number;
    }>;
};

export default function Dashboard({
    summary,
    recentSales,
    lowStockItems,
}: DashboardProps) {
    return (
        <>
            <Head title="Dashboard" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-hidden p-4">
                <div>
                    <Heading
                        title="Панель управления"
                        description="Обзор текущих продаж, смен и складских запасов."
                    />
                </div>

                <div className="grid gap-4 xl:grid-cols-[repeat(4,minmax(0,1fr))]">
                    <Card className="border">
                        <CardHeader>
                            <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                <ShoppingCart className="size-4" />
                                Продаж всего
                            </div>
                            <CardTitle className="text-3xl">
                                {summary.total_sales}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-sm text-muted-foreground">
                                Из всех зарегистрированных чеков на платформе.
                            </p>
                        </CardContent>
                    </Card>
                    <Card className="border">
                        <CardHeader>
                            <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                <Zap className="size-4" />
                                За сегодня
                            </div>
                            <CardTitle className="text-3xl">
                                {summary.today_sales}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-sm text-muted-foreground">
                                Число продаж за текущий день.
                            </p>
                        </CardContent>
                    </Card>
                    <Card className="border">
                        <CardHeader>
                            <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                <Banknote className="size-4" />
                                Выручка сегодня
                            </div>
                            <CardTitle className="text-3xl">
                                {formatAmount(summary.revenue_today)}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-sm text-muted-foreground">
                                Сумма всех оформленных продаж за сегодня.
                            </p>
                        </CardContent>
                    </Card>
                    <Card className="border">
                        <CardHeader>
                            <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                <Package className="size-4" />
                                Товаров на складе
                            </div>
                            <CardTitle className="text-3xl">
                                {summary.products}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-sm text-muted-foreground">
                                Количество уникальных позиций на складе.
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-4 xl:grid-cols-[1.5fr_1fr]">
                    <Card className="border">
                        <CardHeader>
                            <div className="flex items-center justify-between gap-4">
                                <div>
                                    <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                        <ClipboardList className="size-4" />
                                        Последние продажи
                                    </div>
                                    <p className="text-sm text-muted-foreground">
                                        Последние пять транзакций.
                                    </p>
                                </div>
                                <Badge variant="secondary">
                                    {summary.active_shifts} смены
                                </Badge>
                            </div>
                        </CardHeader>
                        <CardContent className="overflow-x-auto">
                            <table className="w-full min-w-[640px] text-sm">
                                <thead className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3">Дата</th>
                                        <th className="px-4 py-3">Чек</th>
                                        <th className="px-4 py-3">Оплата</th>
                                        <th className="px-4 py-3 text-right">
                                            Сумма
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {recentSales.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={4}
                                                className="px-4 py-8 text-center text-muted-foreground"
                                            >
                                                Нет данных о последних продажах.
                                            </td>
                                        </tr>
                                    ) : (
                                        recentSales.map((sale) => (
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
                                                    <Badge variant="outline">
                                                        {paymentLabel(
                                                            sale.payment_method,
                                                        )}
                                                    </Badge>
                                                </td>
                                                <td className="px-4 py-3 text-right font-semibold">
                                                    {formatAmount(
                                                        sale.total_amount,
                                                    )}
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </CardContent>
                    </Card>

                    <Card className="border">
                        <CardHeader>
                            <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                <TrendingUp className="size-4" />
                                Товары с низким остатком
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div className="space-y-3">
                                {lowStockItems.length === 0 ? (
                                    <div className="rounded-xl border border-dashed border-muted/40 bg-muted/5 px-4 py-8 text-center text-sm text-muted-foreground">
                                        У всех товаров достаточный запас.
                                    </div>
                                ) : (
                                    lowStockItems.map((item) => (
                                        <div
                                            key={item.id}
                                            className="flex items-center justify-between rounded-xl border border-border bg-background px-4 py-3"
                                        >
                                            <div>
                                                <div className="font-medium">
                                                    {item.name}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {item.quantity} шт.
                                                </div>
                                            </div>
                                            <Badge
                                                variant={
                                                    item.quantity < 5
                                                        ? 'destructive'
                                                        : 'secondary'
                                                }
                                            >
                                                {item.quantity}
                                            </Badge>
                                        </div>
                                    ))
                                )}
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <section className="rounded-xl border bg-card p-4">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 className="text-lg font-semibold">
                                Быстрые действия
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                Перейти к основным разделам системы.
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-3">
                            <Link href={pos.index()} className="inline-flex">
                                <Button variant="default">Открыть POS</Button>
                            </Link>
                            <Link
                                href={reports.sales()}
                                className="inline-flex"
                            >
                                <Button variant="secondary">
                                    Отчет продаж
                                </Button>
                            </Link>
                            <Link
                                href={warehouse.index()}
                                className="inline-flex"
                            >
                                <Button variant="outline">Склад</Button>
                            </Link>
                        </div>
                    </div>
                </section>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
