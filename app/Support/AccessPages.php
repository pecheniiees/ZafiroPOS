<?php

namespace App\Support;

use App\Models\Organization;
use App\Models\RolePageAccess;
use App\Models\User;

class AccessPages
{
    public const DASHBOARD = 'dashboard';

    public const POS = 'pos';

    public const WAREHOUSE = 'warehouse';

    public const REPORTS_SALES = 'reports_sales';

    public const USERS = 'users';

    public const SETTINGS_ACCESS = 'settings_access';

    public const CAFE_MENU_CARDS = 'cafe_menu_cards';

    public const CAFE_RECIPE_COSTING = 'cafe_recipe_costing';

    public const CAFE_FLOOR_PLAN = 'cafe_floor_plan';

    public const CLOTHING_ASSORTMENT = 'clothing_assortment';

    public const CLOTHING_SIZES = 'clothing_sizes';

    public const CLOTHING_COLLECTIONS = 'clothing_collections';

    /**
     * @return array<int, array{key: string, title: string, description: string, path: string, organization_types: array<int, string>|null}>
     */
    public static function pages(?string $organizationType = null): array
    {
        return array_values(array_filter(
            self::allPages(),
            fn (array $page): bool => $organizationType === null
                || $page['organization_types'] === null
                || in_array($organizationType, $page['organization_types'], true),
        ));
    }

    /**
     * @return array<int, array{key: string, title: string, description: string, path: string, organization_types: array<int, string>|null}>
     */
    private static function allPages(): array
    {
        return [
            [
                'key' => self::DASHBOARD,
                'title' => 'Админпанель',
                'description' => 'Сводка продаж, смен и складских остатков.',
                'path' => '/dashboard',
                'organization_types' => null,
            ],
            [
                'key' => self::POS,
                'title' => 'Касса',
                'description' => 'POS-продажи, чеки, открытие и закрытие смен.',
                'path' => '/pos',
                'organization_types' => null,
            ],
            [
                'key' => self::WAREHOUSE,
                'title' => 'Склад',
                'description' => 'Товары, остатки, штрихкоды, оприходование и списание.',
                'path' => '/warehouse',
                'organization_types' => null,
            ],
            [
                'key' => self::REPORTS_SALES,
                'title' => 'Отчеты продаж',
                'description' => 'История прошлых продаж и закрытых смен.',
                'path' => '/reports/sales',
                'organization_types' => null,
            ],
            [
                'key' => self::USERS,
                'title' => 'Сотрудники',
                'description' => 'Создание и редактирование работников магазина.',
                'path' => '/users',
                'organization_types' => null,
            ],
            [
                'key' => self::SETTINGS_ACCESS,
                'title' => 'Настройка доступа',
                'description' => 'Матрица доступа ролей к страницам системы.',
                'path' => '/settings/access',
                'organization_types' => null,
            ],
            [
                'key' => self::CAFE_MENU_CARDS,
                'title' => 'Карточки блюд',
                'description' => 'Создание технологических карточек для меню кафе.',
                'path' => '/cafe/menu-cards',
                'organization_types' => [Organization::TYPE_CAFE],
            ],
            [
                'key' => self::CAFE_RECIPE_COSTING,
                'title' => 'Калькуляция блюд',
                'description' => 'Расчет себестоимости, наценки и цены продажи блюд.',
                'path' => '/cafe/recipe-costing',
                'organization_types' => [Organization::TYPE_CAFE],
            ],
            [
                'key' => self::CAFE_FLOOR_PLAN,
                'title' => 'Карта зала',
                'description' => 'Схема столов, зон и посадочных мест заведения.',
                'path' => '/cafe/floor-plan',
                'organization_types' => [Organization::TYPE_CAFE],
            ],
            [
                'key' => self::CLOTHING_ASSORTMENT,
                'title' => 'Ассортимент',
                'description' => 'Модели одежды, артикулы, цвета и сезонность.',
                'path' => '/clothing/assortment',
                'organization_types' => [Organization::TYPE_CLOTHING_STORE],
            ],
            [
                'key' => self::CLOTHING_SIZES,
                'title' => 'Размерные сетки',
                'description' => 'Размеры, ростовки и варианты посадки товаров.',
                'path' => '/clothing/sizes',
                'organization_types' => [Organization::TYPE_CLOTHING_STORE],
            ],
            [
                'key' => self::CLOTHING_COLLECTIONS,
                'title' => 'Коллекции',
                'description' => 'Сезонные коллекции, капсулы и плановые поставки.',
                'path' => '/clothing/collections',
                'organization_types' => [Organization::TYPE_CLOTHING_STORE],
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function keys(?string $organizationType = null): array
    {
        return array_column(self::pages($organizationType), 'key');
    }

    public static function canAccess(User $user, string $page): bool
    {
        if ($user->organization_id === null) {
            return false;
        }

        $organizationType = $user->organization?->type;

        if ($organizationType === null || ! in_array($page, self::keys($organizationType), true)) {
            return false;
        }

        if ($user->isAdministrator()) {
            return true;
        }

        $allowed = RolePageAccess::query()
            ->where('organization_id', $user->organization_id)
            ->where('role', $user->role)
            ->where('page', $page)
            ->value('allowed');

        return $allowed === null ? true : (bool) $allowed;
    }

    /**
     * @return array<string, bool>
     */
    public static function accessMap(User $user): array
    {
        $access = [];

        foreach (self::keys() as $page) {
            $access[$page] = self::canAccess($user, $page);
        }

        return $access;
    }
}
