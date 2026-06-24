import { useForm } from '@inertiajs/react';
import { Calculator, ChefHat, Plus, Save, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useMemo, useState } from 'react';
import { BusinessModulePage } from '@/components/business-module-page';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';

type MenuCardStatus = 'draft' | 'active';

type Metric = {
    label: string;
    value: string;
    detail: string;
};

type SelectOption<T extends string> = {
    value: T;
    label: string;
};

type WarehouseItem = {
    id: number;
    name: string;
    barcode: string;
    image_url: string | null;
    quantity: number;
    purchase_price: number;
    sale_price: number;
};

type MenuCardIngredient = {
    id: number;
    warehouse_item_id: number;
    name: string;
    barcode: string;
    quantity: number;
    unit_cost: number;
    total_cost: number;
};

type MenuCard = {
    id: number;
    name: string;
    category: string;
    portion: string;
    status: MenuCardStatus;
    status_label: string;
    sale_price: number;
    cost_price: number;
    margin: number;
    food_cost_percent: number;
    ingredients: MenuCardIngredient[];
};

type IngredientInput = {
    warehouse_item_id: string;
    quantity: string;
};

type CreateMenuCardFormData = {
    name: string;
    category: string;
    portion: string;
    sale_price: string;
    status: MenuCardStatus;
    ingredients: IngredientInput[];
};

type Props = {
    cards: MenuCard[];
    warehouseItems: WarehouseItem[];
    statusOptions: SelectOption<MenuCardStatus>[];
    metrics: Metric[];
};

const amountFormatter = new Intl.NumberFormat('ru-RU', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

function formatAmount(value: number): string {
    return amountFormatter.format(value);
}

function formatPercent(value: number): string {
    return `${amountFormatter.format(value)}%`;
}

function statusVariant(status: MenuCardStatus): 'secondary' | 'outline' {
    return status === 'active' ? 'secondary' : 'outline';
}

function firstIngredient(items: WarehouseItem[]): IngredientInput {
    return {
        warehouse_item_id: items[0]?.id ? String(items[0].id) : '',
        quantity: '1',
    };
}

export default function CafeMenuCards({
    cards,
    warehouseItems,
    statusOptions,
    metrics,
}: Props) {
    const [selectedCardId, setSelectedCardId] = useState<number | null>(
        cards[0]?.id ?? null,
    );
    const selectedCard =
        cards.find((card) => card.id === selectedCardId) ?? cards[0] ?? null;
    const createForm = useForm<CreateMenuCardFormData>({
        name: '',
        category: '',
        portion: '',
        sale_price: '',
        status: 'draft',
        ingredients: [firstIngredient(warehouseItems)],
    });

    const ingredientRows = useMemo(
        () =>
            createForm.data.ingredients.map((ingredient) => {
                const item = warehouseItems.find(
                    (warehouseItem) =>
                        warehouseItem.id ===
                        Number(ingredient.warehouse_item_id),
                );
                const quantityAmount = Number(ingredient.quantity || 0);
                const unitCost = item?.purchase_price ?? 0;

                return {
                    ...ingredient,
                    item,
                    quantityAmount,
                    unitCost,
                    totalCost: quantityAmount * unitCost,
                };
            }),
        [createForm.data.ingredients, warehouseItems],
    );
    const formCostPrice = ingredientRows.reduce(
        (total, row) => total + row.totalCost,
        0,
    );
    const formSalePrice = Number(createForm.data.sale_price || 0);
    const formMargin = formSalePrice - formCostPrice;
    const formFoodCostPercent =
        formSalePrice > 0 ? (formCostPrice / formSalePrice) * 100 : 0;
    const recommendedPrice =
        formCostPrice > 0 ? Math.ceil(formCostPrice / 0.35 / 100) * 100 : 0;

    const setIngredient = (
        index: number,
        key: keyof IngredientInput,
        value: string,
    ) => {
        createForm.setData({
            ...createForm.data,
            ingredients: createForm.data.ingredients.map((ingredient, row) =>
                row === index ? { ...ingredient, [key]: value } : ingredient,
            ),
        });
    };

    const addIngredient = () => {
        createForm.setData({
            ...createForm.data,
            ingredients: [
                ...createForm.data.ingredients,
                firstIngredient(warehouseItems),
            ],
        });
    };

    const removeIngredient = (index: number) => {
        createForm.setData({
            ...createForm.data,
            ingredients: createForm.data.ingredients.filter(
                (_, row) => row !== index,
            ),
        });
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        createForm.post('/cafe/menu-cards', {
            preserveScroll: true,
            onSuccess: () => {
                createForm.setData({
                    name: '',
                    category: '',
                    portion: '',
                    sale_price: '',
                    status: 'draft',
                    ingredients: [firstIngredient(warehouseItems)],
                });
            },
        });
    };

    return (
        <BusinessModulePage
            title="Карточки блюд"
            description="Технологические карточки, порции, категории и цены меню."
            badge="Кафе"
            metrics={metrics}
        >
            <div className="grid gap-4 2xl:grid-cols-[460px_minmax(0,1fr)]">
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
                        <form className="grid gap-4" onSubmit={handleSubmit}>
                            <div className="grid gap-2">
                                <Label htmlFor="dish_name">
                                    Название блюда
                                </Label>
                                <Input
                                    id="dish_name"
                                    value={createForm.data.name}
                                    onChange={(event) =>
                                        createForm.setData(
                                            'name',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Рамен с говядиной"
                                />
                                <InputError message={createForm.errors.name} />
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="dish_category">
                                        Категория
                                    </Label>
                                    <Input
                                        id="dish_category"
                                        value={createForm.data.category}
                                        onChange={(event) =>
                                            createForm.setData(
                                                'category',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Горячее"
                                    />
                                    <InputError
                                        message={createForm.errors.category}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="dish_status">Статус</Label>
                                    <Select
                                        value={createForm.data.status}
                                        onValueChange={(value) =>
                                            createForm.setData(
                                                'status',
                                                value as MenuCardStatus,
                                            )
                                        }
                                    >
                                        <SelectTrigger
                                            id="dish_status"
                                            className="w-full"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {statusOptions.map((option) => (
                                                <SelectItem
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={createForm.errors.status}
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="dish_portion">Выход</Label>
                                    <Input
                                        id="dish_portion"
                                        value={createForm.data.portion}
                                        onChange={(event) =>
                                            createForm.setData(
                                                'portion',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="350 г"
                                    />
                                    <InputError
                                        message={createForm.errors.portion}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="dish_price">Цена</Label>
                                    <Input
                                        id="dish_price"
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
                                        placeholder="3900"
                                    />
                                    <InputError
                                        message={createForm.errors.sale_price}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-3 rounded-lg border p-3">
                                <div className="flex items-center justify-between gap-3">
                                    <div className="font-medium">
                                        Состав со склада
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={addIngredient}
                                        disabled={warehouseItems.length === 0}
                                    >
                                        <Plus className="size-4" />
                                        Ингредиент
                                    </Button>
                                </div>

                                {warehouseItems.length === 0 && (
                                    <div className="rounded-md border border-dashed p-4 text-sm text-muted-foreground">
                                        Сначала добавьте продукты на склад.
                                    </div>
                                )}

                                <div className="grid gap-3">
                                    {ingredientRows.map((row, index) => (
                                        <div
                                            key={index}
                                            className="grid gap-2 rounded-md border bg-background p-3"
                                        >
                                            <div className="grid gap-2">
                                                <Label
                                                    htmlFor={`ingredient_${index}`}
                                                >
                                                    Позиция склада
                                                </Label>
                                                <Select
                                                    value={
                                                        row.warehouse_item_id
                                                    }
                                                    onValueChange={(value) =>
                                                        setIngredient(
                                                            index,
                                                            'warehouse_item_id',
                                                            value,
                                                        )
                                                    }
                                                    disabled={
                                                        warehouseItems.length ===
                                                        0
                                                    }
                                                >
                                                    <SelectTrigger
                                                        id={`ingredient_${index}`}
                                                        className="w-full"
                                                    >
                                                        <SelectValue placeholder="Выберите продукт" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {warehouseItems.map(
                                                            (item) => (
                                                                <SelectItem
                                                                    key={
                                                                        item.id
                                                                    }
                                                                    value={String(
                                                                        item.id,
                                                                    )}
                                                                >
                                                                    {item.name}
                                                                </SelectItem>
                                                            ),
                                                        )}
                                                    </SelectContent>
                                                </Select>
                                            </div>

                                            <div className="grid grid-cols-[minmax(0,1fr)_auto] gap-2">
                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={`ingredient_quantity_${index}`}
                                                    >
                                                        Количество
                                                    </Label>
                                                    <Input
                                                        id={`ingredient_quantity_${index}`}
                                                        type="number"
                                                        min="0.001"
                                                        step="0.001"
                                                        value={row.quantity}
                                                        onChange={(event) =>
                                                            setIngredient(
                                                                index,
                                                                'quantity',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                    />
                                                </div>
                                                <div className="flex items-end">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="icon"
                                                        onClick={() =>
                                                            removeIngredient(
                                                                index,
                                                            )
                                                        }
                                                        disabled={
                                                            createForm.data
                                                                .ingredients
                                                                .length === 1
                                                        }
                                                        aria-label="Удалить ингредиент"
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                </div>
                                            </div>

                                            <div className="flex items-center justify-between gap-2 text-sm">
                                                <span className="text-muted-foreground">
                                                    Закуп:{' '}
                                                    {formatAmount(row.unitCost)}
                                                </span>
                                                <span className="font-medium">
                                                    {formatAmount(
                                                        row.totalCost,
                                                    )}
                                                </span>
                                            </div>
                                        </div>
                                    ))}
                                </div>

                                <InputError
                                    message={createForm.errors.ingredients}
                                />
                            </div>

                            <div className="grid gap-2 rounded-lg border bg-muted/20 p-3 text-sm">
                                <div className="flex justify-between">
                                    <span className="text-muted-foreground">
                                        Себестоимость
                                    </span>
                                    <span className="font-semibold">
                                        {formatAmount(formCostPrice)}
                                    </span>
                                </div>
                                <div className="flex justify-between">
                                    <span className="text-muted-foreground">
                                        Фудкост
                                    </span>
                                    <span
                                        className={cn(
                                            'font-medium',
                                            formFoodCostPercent > 40 &&
                                                'text-destructive',
                                        )}
                                    >
                                        {formatPercent(formFoodCostPercent)}
                                    </span>
                                </div>
                                <div className="flex justify-between">
                                    <span className="text-muted-foreground">
                                        Маржа
                                    </span>
                                    <span className="font-semibold">
                                        {formatAmount(formMargin)}
                                    </span>
                                </div>
                                <div className="flex justify-between">
                                    <span className="text-muted-foreground">
                                        Цена при фудкосте 35%
                                    </span>
                                    <span className="font-medium">
                                        {formatAmount(recommendedPrice)}
                                    </span>
                                </div>
                            </div>

                            <Button
                                type="submit"
                                disabled={
                                    createForm.processing ||
                                    warehouseItems.length === 0
                                }
                            >
                                <Save className="size-4" />
                                Сохранить карточку
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <div className="grid min-w-0 gap-4">
                    <Card className="border">
                        <CardHeader>
                            <div className="flex items-center justify-between gap-3">
                                <CardTitle className="text-base">
                                    Карточки меню
                                </CardTitle>
                                <Badge variant="secondary">
                                    {cards.length}
                                </Badge>
                            </div>
                        </CardHeader>
                        <CardContent className="overflow-x-auto">
                            <table className="w-full min-w-[920px] text-sm">
                                <thead className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3">Блюдо</th>
                                        <th className="px-4 py-3">Категория</th>
                                        <th className="px-4 py-3">Выход</th>
                                        <th className="px-4 py-3 text-right">
                                            Себестоимость
                                        </th>
                                        <th className="px-4 py-3 text-right">
                                            Цена
                                        </th>
                                        <th className="px-4 py-3 text-right">
                                            Фудкост
                                        </th>
                                        <th className="px-4 py-3 text-right">
                                            Маржа
                                        </th>
                                        <th className="px-4 py-3 text-right">
                                            Статус
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {cards.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={8}
                                                className="px-4 py-8 text-center text-muted-foreground"
                                            >
                                                Карточек пока нет
                                            </td>
                                        </tr>
                                    )}

                                    {cards.map((card) => (
                                        <tr
                                            key={card.id}
                                            className={cn(
                                                'cursor-pointer border-b transition last:border-0 hover:bg-muted/50',
                                                selectedCard?.id === card.id &&
                                                    'bg-muted/40',
                                            )}
                                            onClick={() =>
                                                setSelectedCardId(card.id)
                                            }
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
                                            <td className="px-4 py-3 text-right font-medium">
                                                {formatAmount(card.cost_price)}
                                            </td>
                                            <td className="px-4 py-3 text-right font-semibold">
                                                {formatAmount(card.sale_price)}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {formatPercent(
                                                    card.food_cost_percent,
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right font-semibold">
                                                {formatAmount(card.margin)}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <Badge
                                                    variant={statusVariant(
                                                        card.status,
                                                    )}
                                                >
                                                    {card.status_label}
                                                </Badge>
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
                                <Calculator className="size-4 text-muted-foreground" />
                                <CardTitle className="text-base">
                                    Калькуляция
                                </CardTitle>
                            </div>
                        </CardHeader>
                        <CardContent>
                            {!selectedCard && (
                                <div className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                                    Выберите или создайте карточку блюда
                                </div>
                            )}

                            {selectedCard && (
                                <div className="grid gap-4 xl:grid-cols-[minmax(0,1fr)_280px]">
                                    <div className="overflow-x-auto rounded-lg border">
                                        <table className="w-full min-w-[640px] text-sm">
                                            <thead className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                                                <tr>
                                                    <th className="px-4 py-3">
                                                        Ингредиент
                                                    </th>
                                                    <th className="px-4 py-3">
                                                        Количество
                                                    </th>
                                                    <th className="px-4 py-3 text-right">
                                                        Закуп
                                                    </th>
                                                    <th className="px-4 py-3 text-right">
                                                        Стоимость
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {selectedCard.ingredients.map(
                                                    (ingredient) => (
                                                        <tr
                                                            key={ingredient.id}
                                                            className="border-b last:border-0"
                                                        >
                                                            <td className="px-4 py-3 font-medium">
                                                                {
                                                                    ingredient.name
                                                                }
                                                                <div className="font-mono text-xs text-muted-foreground">
                                                                    {
                                                                        ingredient.barcode
                                                                    }
                                                                </div>
                                                            </td>
                                                            <td className="px-4 py-3">
                                                                {
                                                                    ingredient.quantity
                                                                }
                                                            </td>
                                                            <td className="px-4 py-3 text-right">
                                                                {formatAmount(
                                                                    ingredient.unit_cost,
                                                                )}
                                                            </td>
                                                            <td className="px-4 py-3 text-right font-semibold">
                                                                {formatAmount(
                                                                    ingredient.total_cost,
                                                                )}
                                                            </td>
                                                        </tr>
                                                    ),
                                                )}
                                            </tbody>
                                        </table>
                                    </div>

                                    <div className="grid content-start gap-3 rounded-lg border bg-muted/20 p-4 text-sm">
                                        <div>
                                            <div className="text-xs text-muted-foreground">
                                                Блюдо
                                            </div>
                                            <div className="font-semibold">
                                                {selectedCard.name}
                                            </div>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-muted-foreground">
                                                Себестоимость
                                            </span>
                                            <span className="font-semibold">
                                                {formatAmount(
                                                    selectedCard.cost_price,
                                                )}
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-muted-foreground">
                                                Цена
                                            </span>
                                            <span className="font-semibold">
                                                {formatAmount(
                                                    selectedCard.sale_price,
                                                )}
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-muted-foreground">
                                                Фудкост
                                            </span>
                                            <span className="font-medium">
                                                {formatPercent(
                                                    selectedCard.food_cost_percent,
                                                )}
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-muted-foreground">
                                                Маржа
                                            </span>
                                            <span className="font-semibold">
                                                {formatAmount(
                                                    selectedCard.margin,
                                                )}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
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
