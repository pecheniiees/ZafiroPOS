<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\WarehouseItem;
use App\Models\WarehouseMovement;
use Illuminate\Database\Seeder;
use InvalidArgumentException;

class FishingStoreProductSeeder extends Seeder
{
    public function run(?int $organizationId = null): void
    {
        $organizationId ??= $this->resolveOrganizationId();

        foreach ($this->products() as $index => $product) {
            $barcode = $this->ean13('290'.str_pad((string) ($index + 1), 9, '0', STR_PAD_LEFT));
            $item = WarehouseItem::query()->firstOrNew([
                'organization_id' => $organizationId,
                'barcode' => $barcode,
            ]);
            $isNew = ! $item->exists;

            $item->fill([
                'organization_id' => $organizationId,
                'name' => $product['name'],
                'purchase_price' => $product['purchase_price'],
                'sale_price' => $product['sale_price'],
            ]);

            if ($isNew) {
                $item->quantity = $product['quantity'];
            }

            $item->save();

            if ($isNew && $product['quantity'] > 0) {
                $item->movements()->create([
                    'organization_id' => $organizationId,
                    'type' => WarehouseMovement::TYPE_RECEIPT,
                    'quantity' => $product['quantity'],
                    'comment' => 'Начальный остаток из сидера рыболовного магазина',
                ]);
            }
        }
    }

    private function resolveOrganizationId(): int
    {
        $organizationId = (int) Organization::query()->value('id');

        if ($organizationId === 0) {
            throw new InvalidArgumentException('Create an organization before seeding products.');
        }

        return $organizationId;
    }

    /**
     * @return array<int, array{name: string, quantity: int, purchase_price: float, sale_price: float}>
     */
    private function products(): array
    {
        return [
            ['name' => 'Удилище поплавочное 4 м', 'quantity' => 8, 'purchase_price' => 4200, 'sale_price' => 5900],
            ['name' => 'Удилище поплавочное 5 м', 'quantity' => 6, 'purchase_price' => 5200, 'sale_price' => 7400],
            ['name' => 'Спиннинг универсальный 2.4 м 10-30 г', 'quantity' => 7, 'purchase_price' => 9800, 'sale_price' => 13900],
            ['name' => 'Спиннинг ультралайт 2.1 м 2-10 г', 'quantity' => 5, 'purchase_price' => 11200, 'sale_price' => 15900],
            ['name' => 'Фидерное удилище 3.6 м 60-120 г', 'quantity' => 4, 'purchase_price' => 14800, 'sale_price' => 20900],
            ['name' => 'Катушка безынерционная 2000', 'quantity' => 10, 'purchase_price' => 6500, 'sale_price' => 9500],
            ['name' => 'Катушка безынерционная 3000', 'quantity' => 9, 'purchase_price' => 7800, 'sale_price' => 11200],
            ['name' => 'Катушка фидерная 5000', 'quantity' => 5, 'purchase_price' => 12500, 'sale_price' => 17900],
            ['name' => 'Леска монофильная 0.18 мм 100 м', 'quantity' => 24, 'purchase_price' => 850, 'sale_price' => 1300],
            ['name' => 'Леска монофильная 0.25 мм 100 м', 'quantity' => 22, 'purchase_price' => 950, 'sale_price' => 1450],
            ['name' => 'Плетеный шнур 0.12 мм 150 м', 'quantity' => 16, 'purchase_price' => 3200, 'sale_price' => 4900],
            ['name' => 'Флюорокарбон 0.22 мм 50 м', 'quantity' => 14, 'purchase_price' => 2400, 'sale_price' => 3600],
            ['name' => 'Крючки N8 упаковка 10 шт', 'quantity' => 40, 'purchase_price' => 350, 'sale_price' => 600],
            ['name' => 'Крючки N10 упаковка 10 шт', 'quantity' => 38, 'purchase_price' => 350, 'sale_price' => 600],
            ['name' => 'Поводки стальные 20 см 5 шт', 'quantity' => 25, 'purchase_price' => 700, 'sale_price' => 1100],
            ['name' => 'Поплавок 2 г', 'quantity' => 35, 'purchase_price' => 280, 'sale_price' => 500],
            ['name' => 'Поплавок 5 г', 'quantity' => 35, 'purchase_price' => 320, 'sale_price' => 550],
            ['name' => 'Набор грузил дробинок 60 г', 'quantity' => 30, 'purchase_price' => 520, 'sale_price' => 850],
            ['name' => 'Грузило оливка 10 г 5 шт', 'quantity' => 28, 'purchase_price' => 450, 'sale_price' => 750],
            ['name' => 'Кормушка фидерная 40 г', 'quantity' => 26, 'purchase_price' => 420, 'sale_price' => 750],
            ['name' => 'Кормушка фидерная 60 г', 'quantity' => 26, 'purchase_price' => 480, 'sale_price' => 820],
            ['name' => 'Вертлюги с застежкой N10 10 шт', 'quantity' => 36, 'purchase_price' => 450, 'sale_price' => 800],
            ['name' => 'Блесна колеблющаяся 12 г серебро', 'quantity' => 18, 'purchase_price' => 900, 'sale_price' => 1500],
            ['name' => 'Блесна вращающаяся N2', 'quantity' => 18, 'purchase_price' => 950, 'sale_price' => 1600],
            ['name' => 'Воблер Minnow 90 мм натуральный', 'quantity' => 12, 'purchase_price' => 2200, 'sale_price' => 3400],
            ['name' => 'Воблер Crank 55 мм кислотный', 'quantity' => 12, 'purchase_price' => 2100, 'sale_price' => 3300],
            ['name' => 'Силиконовая приманка виброхвост 75 мм 5 шт', 'quantity' => 24, 'purchase_price' => 850, 'sale_price' => 1350],
            ['name' => 'Силиконовая приманка твистер 50 мм 10 шт', 'quantity' => 24, 'purchase_price' => 780, 'sale_price' => 1250],
            ['name' => 'Джиг-головка 8 г 5 шт', 'quantity' => 30, 'purchase_price' => 650, 'sale_price' => 1050],
            ['name' => 'Джиг-головка 12 г 5 шт', 'quantity' => 30, 'purchase_price' => 700, 'sale_price' => 1100],
            ['name' => 'Прикормка универсальная 1 кг', 'quantity' => 20, 'purchase_price' => 900, 'sale_price' => 1450],
            ['name' => 'Прикормка карась 1 кг', 'quantity' => 20, 'purchase_price' => 950, 'sale_price' => 1500],
            ['name' => 'Бойлы клубника 14 мм 500 г', 'quantity' => 12, 'purchase_price' => 1800, 'sale_price' => 2700],
            ['name' => 'Искусственный опарыш банка', 'quantity' => 14, 'purchase_price' => 650, 'sale_price' => 1100],
            ['name' => 'Подсачек складной 2 м', 'quantity' => 7, 'purchase_price' => 5200, 'sale_price' => 7800],
            ['name' => 'Садок рыболовный 2.5 м', 'quantity' => 6, 'purchase_price' => 4300, 'sale_price' => 6500],
            ['name' => 'Коробка для снастей 3 секции', 'quantity' => 16, 'purchase_price' => 1600, 'sale_price' => 2500],
            ['name' => 'Ящик рыболовный с сиденьем', 'quantity' => 5, 'purchase_price' => 7600, 'sale_price' => 10900],
            ['name' => 'Чехол для удилищ 130 см', 'quantity' => 8, 'purchase_price' => 3400, 'sale_price' => 5200],
            ['name' => 'Ножницы для лески', 'quantity' => 18, 'purchase_price' => 750, 'sale_price' => 1200],
        ];
    }

    private function ean13(string $base): string
    {
        if (strlen($base) !== 12 || ! ctype_digit($base)) {
            throw new InvalidArgumentException('EAN-13 base must contain exactly 12 digits.');
        }

        $sum = 0;

        foreach (str_split($base) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 === 0 ? 1 : 3);
        }

        return $base.((10 - ($sum % 10)) % 10);
    }
}
