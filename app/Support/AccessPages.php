<?php

namespace App\Support;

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

    /**
     * @return array<int, array{key: string, title: string, description: string, path: string}>
     */
    public static function pages(): array
    {
        return [
            [
                'key' => self::DASHBOARD,
                'title' => 'Админпанель',
                'description' => 'Сводка продаж, смен и складских остатков.',
                'path' => '/dashboard',
            ],
            [
                'key' => self::POS,
                'title' => 'Касса',
                'description' => 'POS-продажи, чеки, открытие и закрытие смен.',
                'path' => '/pos',
            ],
            [
                'key' => self::WAREHOUSE,
                'title' => 'Склад',
                'description' => 'Товары, остатки, штрихкоды, оприходование и списание.',
                'path' => '/warehouse',
            ],
            [
                'key' => self::REPORTS_SALES,
                'title' => 'Отчеты продаж',
                'description' => 'История прошлых продаж и закрытых смен.',
                'path' => '/reports/sales',
            ],
            [
                'key' => self::USERS,
                'title' => 'Сотрудники',
                'description' => 'Создание и редактирование работников магазина.',
                'path' => '/users',
            ],
            [
                'key' => self::SETTINGS_ACCESS,
                'title' => 'Настройка доступа',
                'description' => 'Матрица доступа ролей к страницам системы.',
                'path' => '/settings/access',
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_column(self::pages(), 'key');
    }

    public static function canAccess(User $user, string $page): bool
    {
        if ($user->role === User::ROLE_ADMINISTRATOR) {
            return true;
        }

        if (! in_array($page, self::keys(), true)) {
            return false;
        }

        $allowed = RolePageAccess::query()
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
