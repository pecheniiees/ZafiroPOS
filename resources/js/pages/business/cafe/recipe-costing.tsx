import { Calculator, Percent } from 'lucide-react';
import { BusinessModulePage } from '@/components/business-module-page';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

const ingredients = [
    { name: 'Куриное филе', amount: '140 г', cost: 520 },
    { name: 'Паста', amount: '110 г', cost: 210 },
    { name: 'Сливки', amount: '70 мл', cost: 180 },
    { name: 'Пармезан', amount: '18 г', cost: 240 },
];

const totalCost = ingredients.reduce((sum, item) => sum + item.cost, 0);
const salePrice = 3200;

export default function CafeRecipeCosting() {
    return (
        <BusinessModulePage
            title="Калькуляция блюд"
            description="Себестоимость ингредиентов, наценка, маржинальность и цена продажи."
            badge="Кафе"
            metrics={[
                {
                    label: 'Себестоимость',
                    value: totalCost.toString(),
                    detail: 'На одну порцию',
                },
                {
                    label: 'Цена продажи',
                    value: salePrice.toString(),
                    detail: 'Текущая цена в меню',
                },
                {
                    label: 'Маржа',
                    value: `${salePrice - totalCost}`,
                    detail: 'До операционных расходов',
                },
                { label: 'Наценка', value: '178%', detail: 'От себестоимости' },
            ]}
        >
            <div className="grid gap-4 xl:grid-cols-[1.4fr_360px]">
                <Card className="border">
                    <CardHeader>
                        <div className="flex items-center gap-2">
                            <Calculator className="size-4 text-muted-foreground" />
                            <CardTitle className="text-base">
                                Паста с курицей
                            </CardTitle>
                        </div>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full min-w-[620px] text-sm">
                            <thead className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Ингредиент</th>
                                    <th className="px-4 py-3">Количество</th>
                                    <th className="px-4 py-3 text-right">
                                        Стоимость
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {ingredients.map((ingredient) => (
                                    <tr
                                        key={ingredient.name}
                                        className="border-b last:border-0"
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            {ingredient.name}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {ingredient.amount}
                                        </td>
                                        <td className="px-4 py-3 text-right font-semibold">
                                            {ingredient.cost}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>

                <Card className="border">
                    <CardHeader>
                        <div className="flex items-center gap-2">
                            <Percent className="size-4 text-muted-foreground" />
                            <CardTitle className="text-base">
                                Расчет цены
                            </CardTitle>
                        </div>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <div className="rounded-lg border bg-muted/20 p-4">
                            <div className="text-sm text-muted-foreground">
                                Рекомендуемая цена
                            </div>
                            <div className="mt-1 text-3xl font-semibold">
                                3 400
                            </div>
                        </div>
                        <div className="grid gap-2 text-sm">
                            <div className="flex justify-between">
                                <span className="text-muted-foreground">
                                    Фудкост
                                </span>
                                <span className="font-medium">35.9%</span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-muted-foreground">
                                    Целевая наценка
                                </span>
                                <span className="font-medium">180%</span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-muted-foreground">
                                    Округление
                                </span>
                                <span className="font-medium">до 100</span>
                            </div>
                        </div>
                        <Button type="button">Применить цену</Button>
                    </CardContent>
                </Card>
            </div>
        </BusinessModulePage>
    );
}

CafeRecipeCosting.layout = {
    breadcrumbs: [
        { title: 'Кафе', href: '/cafe/recipe-costing' },
        { title: 'Калькуляция', href: '/cafe/recipe-costing' },
    ],
};
