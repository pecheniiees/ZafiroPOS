import { Plus, Shirt } from 'lucide-react';
import { BusinessModulePage } from '@/components/business-module-page';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const products = [
    {
        sku: 'DR-102',
        name: 'Платье миди',
        color: 'Черный',
        sizes: 'S-L',
        stock: 18,
    },
    {
        sku: 'JK-220',
        name: 'Жакет oversize',
        color: 'Графит',
        sizes: 'XS-M',
        stock: 9,
    },
    {
        sku: 'TS-014',
        name: 'Футболка базовая',
        color: 'Белый',
        sizes: 'XS-XL',
        stock: 42,
    },
];

export default function ClothingAssortment() {
    return (
        <BusinessModulePage
            title="Ассортимент"
            description="Модели, артикулы, цвета, размеры и остатки магазина одежды."
            badge="Магазин одежды"
            metrics={[
                {
                    label: 'Моделей',
                    value: '128',
                    detail: 'В текущем каталоге',
                },
                {
                    label: 'Артикулов',
                    value: '412',
                    detail: 'С учетом цветов и размеров',
                },
                {
                    label: 'Низкий остаток',
                    value: '16',
                    detail: 'Требуют пополнения',
                },
                {
                    label: 'Новые позиции',
                    value: '23',
                    detail: 'За последние 30 дней',
                },
            ]}
        >
            <div className="grid gap-4 xl:grid-cols-[360px_1fr]">
                <Card className="border">
                    <CardHeader>
                        <div className="flex items-center gap-2">
                            <Shirt className="size-4 text-muted-foreground" />
                            <CardTitle className="text-base">
                                Новая модель
                            </CardTitle>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <form className="grid gap-4">
                            <div className="grid gap-2">
                                <Label htmlFor="sku">Артикул</Label>
                                <Input id="sku" placeholder="DR-140" />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="model_name">Модель</Label>
                                <Input
                                    id="model_name"
                                    placeholder="Платье сатиновое"
                                />
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="color">Цвет</Label>
                                    <Input id="color" placeholder="Молочный" />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="sizes">Размеры</Label>
                                    <Input id="sizes" placeholder="XS-L" />
                                </div>
                            </div>
                            <Button type="button">
                                <Plus className="size-4" />
                                Добавить
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card className="border">
                    <CardHeader>
                        <CardTitle className="text-base">
                            Текущий ассортимент
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full min-w-[680px] text-sm">
                            <thead className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Артикул</th>
                                    <th className="px-4 py-3">Модель</th>
                                    <th className="px-4 py-3">Цвет</th>
                                    <th className="px-4 py-3">Размеры</th>
                                    <th className="px-4 py-3 text-right">
                                        Остаток
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {products.map((product) => (
                                    <tr
                                        key={product.sku}
                                        className="border-b last:border-0"
                                    >
                                        <td className="px-4 py-3 font-mono text-xs">
                                            {product.sku}
                                        </td>
                                        <td className="px-4 py-3 font-medium">
                                            {product.name}
                                        </td>
                                        <td className="px-4 py-3">
                                            {product.color}
                                        </td>
                                        <td className="px-4 py-3">
                                            {product.sizes}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Badge
                                                variant={
                                                    product.stock < 10
                                                        ? 'destructive'
                                                        : 'secondary'
                                                }
                                            >
                                                {product.stock}
                                            </Badge>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            </div>
        </BusinessModulePage>
    );
}

ClothingAssortment.layout = {
    breadcrumbs: [
        { title: 'Одежда', href: '/clothing/assortment' },
        { title: 'Ассортимент', href: '/clothing/assortment' },
    ],
};
