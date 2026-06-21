import { CalendarDays, Tags } from 'lucide-react';
import { BusinessModulePage } from '@/components/business-module-page';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

const collections = [
    {
        name: 'Весна 2027',
        season: 'SS',
        items: 48,
        launch: '15.02.2027',
        status: 'План',
    },
    {
        name: 'Office Core',
        season: 'Base',
        items: 32,
        launch: '01.09.2026',
        status: 'Активна',
    },
    {
        name: 'Holiday Capsule',
        season: 'FW',
        items: 18,
        launch: '20.11.2026',
        status: 'Закуп',
    },
];

export default function ClothingCollections() {
    return (
        <BusinessModulePage
            title="Коллекции"
            description="Сезонные коллекции, капсулы, сроки запуска и состав поставок."
            badge="Магазин одежды"
            metrics={[
                {
                    label: 'Коллекций',
                    value: '9',
                    detail: 'Активные и планируемые',
                },
                {
                    label: 'Позиций',
                    value: '286',
                    detail: 'В выбранных коллекциях',
                },
                {
                    label: 'Ближайший запуск',
                    value: '01.09',
                    detail: 'Office Core',
                },
                {
                    label: 'В закупе',
                    value: '2',
                    detail: 'Ожидают поставщиков',
                },
            ]}
        >
            <Card className="border">
                <CardHeader>
                    <div className="flex items-center gap-2">
                        <Tags className="size-4 text-muted-foreground" />
                        <CardTitle className="text-base">
                            План коллекций
                        </CardTitle>
                    </div>
                </CardHeader>
                <CardContent className="grid gap-3">
                    {collections.map((collection) => (
                        <div
                            key={collection.name}
                            className="grid gap-3 rounded-lg border p-4 md:grid-cols-[1fr_120px_140px_120px]"
                        >
                            <div>
                                <div className="font-semibold">
                                    {collection.name}
                                </div>
                                <div className="mt-1 text-sm text-muted-foreground">
                                    {collection.items} позиций
                                </div>
                            </div>
                            <div>
                                <div className="text-xs text-muted-foreground">
                                    Сезон
                                </div>
                                <div className="mt-1 font-medium">
                                    {collection.season}
                                </div>
                            </div>
                            <div>
                                <div className="text-xs text-muted-foreground">
                                    Запуск
                                </div>
                                <div className="mt-1 flex items-center gap-2 font-medium">
                                    <CalendarDays className="size-4" />
                                    {collection.launch}
                                </div>
                            </div>
                            <div className="flex items-start justify-end">
                                <Badge variant="secondary">
                                    {collection.status}
                                </Badge>
                            </div>
                        </div>
                    ))}
                </CardContent>
            </Card>
        </BusinessModulePage>
    );
}

ClothingCollections.layout = {
    breadcrumbs: [
        { title: 'Одежда', href: '/clothing/collections' },
        { title: 'Коллекции', href: '/clothing/collections' },
    ],
};
