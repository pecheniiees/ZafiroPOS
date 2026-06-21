import { Armchair, Map } from 'lucide-react';
import { BusinessModulePage } from '@/components/business-module-page';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { cn } from '@/lib/utils';

const tables = [
    { name: 'A1', seats: 2, status: 'Свободен' },
    { name: 'A2', seats: 4, status: 'Занят' },
    { name: 'A3', seats: 4, status: 'Бронь' },
    { name: 'B1', seats: 6, status: 'Свободен' },
    { name: 'B2', seats: 2, status: 'Занят' },
    { name: 'VIP', seats: 8, status: 'Свободен' },
];

function statusClass(status: string): string {
    if (status === 'Занят') {
        return 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/60 dark:bg-red-950/20 dark:text-red-300';
    }

    if (status === 'Бронь') {
        return 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/60 dark:bg-amber-950/20 dark:text-amber-300';
    }

    return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/20 dark:text-emerald-300';
}

export default function CafeFloorPlan() {
    return (
        <BusinessModulePage
            title="Карта зала"
            description="Столы, зоны обслуживания, посадочные места и текущая загрузка."
            badge="Кафе"
            metrics={[
                {
                    label: 'Столов',
                    value: '18',
                    detail: 'В основном зале и VIP',
                },
                {
                    label: 'Посадочных мест',
                    value: '64',
                    detail: 'С учетом летней зоны',
                },
                { label: 'Занято', value: '7', detail: 'По открытым заказам' },
                { label: 'Брони', value: '4', detail: 'На текущий день' },
            ]}
        >
            <div className="grid gap-4 xl:grid-cols-[1fr_320px]">
                <Card className="border">
                    <CardHeader>
                        <div className="flex items-center gap-2">
                            <Map className="size-4 text-muted-foreground" />
                            <CardTitle className="text-base">
                                Основной зал
                            </CardTitle>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            {tables.map((table) => (
                                <button
                                    key={table.name}
                                    type="button"
                                    className={cn(
                                        'flex aspect-[4/3] flex-col justify-between rounded-lg border p-4 text-left transition hover:shadow-sm',
                                        statusClass(table.status),
                                    )}
                                >
                                    <div className="flex items-center justify-between">
                                        <div className="text-2xl font-semibold">
                                            {table.name}
                                        </div>
                                        <Badge variant="outline">
                                            {table.status}
                                        </Badge>
                                    </div>
                                    <div className="flex items-center gap-2 text-sm">
                                        <Armchair className="size-4" />
                                        {table.seats} мест
                                    </div>
                                </button>
                            ))}
                        </div>
                    </CardContent>
                </Card>

                <Card className="border">
                    <CardHeader>
                        <CardTitle className="text-base">Зоны</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-3 text-sm">
                        {['Основной зал', 'Бар', 'VIP', 'Летняя терраса'].map(
                            (zone) => (
                                <div
                                    key={zone}
                                    className="flex items-center justify-between rounded-lg border px-4 py-3"
                                >
                                    <span className="font-medium">{zone}</span>
                                    <Badge variant="secondary">Активна</Badge>
                                </div>
                            ),
                        )}
                    </CardContent>
                </Card>
            </div>
        </BusinessModulePage>
    );
}

CafeFloorPlan.layout = {
    breadcrumbs: [
        { title: 'Кафе', href: '/cafe/floor-plan' },
        { title: 'Карта зала', href: '/cafe/floor-plan' },
    ],
};
