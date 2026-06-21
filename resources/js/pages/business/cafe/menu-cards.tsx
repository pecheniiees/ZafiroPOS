import { ChefHat, Plus, Save } from 'lucide-react';
import { BusinessModulePage } from '@/components/business-module-page';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const cards = [
    {
        name: 'Паста с курицей',
        category: 'Горячее',
        portion: '320 г',
        price: '3 200',
        status: 'Активно',
    },
    {
        name: 'Салат с тунцом',
        category: 'Салаты',
        portion: '240 г',
        price: '2 600',
        status: 'Активно',
    },
    {
        name: 'Лимонад ягодный',
        category: 'Напитки',
        portion: '400 мл',
        price: '1 400',
        status: 'Черновик',
    },
];

export default function CafeMenuCards() {
    return (
        <BusinessModulePage
            title="Карточки блюд"
            description="Технологические карточки, порции, категории и цены меню."
            badge="Кафе"
            metrics={[
                { label: 'Карточек', value: '24', detail: '18 активны в меню' },
                {
                    label: 'Категорий',
                    value: '6',
                    detail: 'Кухня, бар и десерты',
                },
                {
                    label: 'Средняя цена',
                    value: '2 480',
                    detail: 'По активным позициям',
                },
                { label: 'Черновиков', value: '3', detail: 'Ожидают проверки' },
            ]}
        >
            <div className="grid gap-4 xl:grid-cols-[380px_1fr]">
                <Card className="border">
                    <CardHeader>
                        <div className="flex items-center gap-2">
                            <ChefHat className="size-4 text-muted-foreground" />
                            <CardTitle className="text-base">
                                Новая карточка
                            </CardTitle>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <form className="grid gap-4">
                            <div className="grid gap-2">
                                <Label htmlFor="dish_name">
                                    Название блюда
                                </Label>
                                <Input
                                    id="dish_name"
                                    placeholder="Рамен с говядиной"
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="dish_category">Категория</Label>
                                <Input
                                    id="dish_category"
                                    placeholder="Горячее"
                                />
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="dish_portion">Выход</Label>
                                    <Input
                                        id="dish_portion"
                                        placeholder="350 г"
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="dish_price">Цена</Label>
                                    <Input id="dish_price" placeholder="3900" />
                                </div>
                            </div>
                            <Button type="button">
                                <Save className="size-4" />
                                Сохранить
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card className="border">
                    <CardHeader>
                        <div className="flex items-center justify-between gap-3">
                            <CardTitle className="text-base">
                                Карточки меню
                            </CardTitle>
                            <Button type="button" variant="outline" size="sm">
                                <Plus className="size-4" />
                                Добавить
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <table className="w-full min-w-[680px] text-sm">
                            <thead className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Блюдо</th>
                                    <th className="px-4 py-3">Категория</th>
                                    <th className="px-4 py-3">Выход</th>
                                    <th className="px-4 py-3 text-right">
                                        Цена
                                    </th>
                                    <th className="px-4 py-3 text-right">
                                        Статус
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {cards.map((card) => (
                                    <tr
                                        key={card.name}
                                        className="border-b last:border-0"
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            {card.name}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {card.category}
                                        </td>
                                        <td className="px-4 py-3">
                                            {card.portion}
                                        </td>
                                        <td className="px-4 py-3 text-right font-semibold">
                                            {card.price}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Badge
                                                variant={
                                                    card.status === 'Активно'
                                                        ? 'secondary'
                                                        : 'outline'
                                                }
                                            >
                                                {card.status}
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

CafeMenuCards.layout = {
    breadcrumbs: [
        { title: 'Кафе', href: '/cafe/menu-cards' },
        { title: 'Карточки блюд', href: '/cafe/menu-cards' },
    ],
};
