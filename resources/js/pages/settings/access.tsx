import { Head, useForm } from '@inertiajs/react';
import { Save, ShieldCheck } from 'lucide-react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';

type RoleKey = 'administrator' | 'cashier' | 'manager';

type PageKey =
    | 'dashboard'
    | 'pos'
    | 'warehouse'
    | 'reports_sales'
    | 'users'
    | 'settings_access'
    | 'cafe_menu_cards'
    | 'cafe_recipe_costing'
    | 'cafe_floor_plan'
    | 'clothing_assortment'
    | 'clothing_sizes'
    | 'clothing_collections';

type RoleOption = {
    value: RoleKey;
    label: string;
};

type AccessPage = {
    key: PageKey;
    title: string;
    description: string;
    path: string;
    organization_types?: string[] | null;
};

type PermissionMatrix = Record<RoleKey, Record<PageKey, boolean>>;

type Props = {
    roles: RoleOption[];
    pages: AccessPage[];
    permissions: PermissionMatrix;
};

export default function AccessSettings({ roles, pages, permissions }: Props) {
    const form = useForm<{
        permissions: PermissionMatrix;
    }>({
        permissions,
    });

    const updatePermission = (
        role: RoleKey,
        page: PageKey,
        allowed: boolean,
    ) => {
        form.setData('permissions', {
            ...form.data.permissions,
            [role]: {
                ...form.data.permissions[role],
                [page]: role === 'administrator' ? true : allowed,
            },
        });
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        form.patch('/settings/access', {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Настройка доступа" />

            <div className="space-y-6">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        variant="small"
                        title="Настройка доступа"
                        description="Выберите, какие роли могут открывать разделы системы."
                    />
                    <Badge variant="secondary">
                        <ShieldCheck className="size-4" />
                        {roles.length} роли
                    </Badge>
                </div>

                <form className="space-y-4" onSubmit={handleSubmit}>
                    <div className="overflow-x-auto rounded-lg border bg-card">
                        <table className="w-full min-w-[840px] text-sm">
                            <thead className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Страница</th>
                                    {roles.map((role) => (
                                        <th
                                            key={role.value}
                                            className="px-4 py-3 text-center"
                                        >
                                            {role.label}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {pages.map((page) => (
                                    <tr
                                        key={page.key}
                                        className="border-b last:border-0"
                                    >
                                        <td className="px-4 py-3">
                                            <div className="font-medium">
                                                {page.title}
                                            </div>
                                            <div className="mt-1 text-xs text-muted-foreground">
                                                {page.description}
                                            </div>
                                            <div className="mt-1 font-mono text-xs text-muted-foreground">
                                                {page.path}
                                            </div>
                                        </td>
                                        {roles.map((role) => {
                                            const isAdministrator =
                                                role.value === 'administrator';

                                            return (
                                                <td
                                                    key={`${page.key}-${role.value}`}
                                                    className="px-4 py-3 text-center"
                                                >
                                                    <Checkbox
                                                        checked={
                                                            form.data
                                                                .permissions[
                                                                role.value
                                                            ][page.key]
                                                        }
                                                        disabled={
                                                            isAdministrator
                                                        }
                                                        aria-label={`${role.label}: ${page.title}`}
                                                        onCheckedChange={(
                                                            checked,
                                                        ) =>
                                                            updatePermission(
                                                                role.value,
                                                                page.key,
                                                                checked ===
                                                                    true,
                                                            )
                                                        }
                                                    />
                                                </td>
                                            );
                                        })}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <InputError message={form.errors.permissions} />

                    <div className="flex items-center justify-between gap-3">
                        <div className="text-sm text-muted-foreground">
                            Администратор всегда имеет полный доступ.
                        </div>
                        <Button type="submit" disabled={form.processing}>
                            <Save className="size-4" />
                            Сохранить
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

AccessSettings.layout = {
    breadcrumbs: [
        {
            title: 'Настройки',
            href: '/settings/access',
        },
        {
            title: 'Настройка доступа',
            href: '/settings/access',
        },
    ],
};
