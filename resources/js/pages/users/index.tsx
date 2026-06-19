import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Search, Users as UsersIcon } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type {
    ManagedUser,
    RoleOption,
    UserRole,
} from '@/components/users/user-form';

type RoleFilter = UserRole | 'all';

type UsersPage = {
    data: ManagedUser[];
    meta: {
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
    };
    links: {
        prev: string | null;
        next: string | null;
    };
};

type Props = {
    users: UsersPage;
    filters: {
        search: string;
        role: UserRole | '';
    };
    roles: RoleOption[];
};

function roleVariant(role: UserRole): 'default' | 'secondary' | 'outline' {
    if (role === 'administrator') {
        return 'default';
    }

    if (role === 'manager') {
        return 'secondary';
    }

    return 'outline';
}

export default function UsersIndex({ users, filters, roles }: Props) {
    const [search, setSearch] = useState(filters.search);
    const [role, setRole] = useState<RoleFilter>(filters.role || 'all');

    const applyFilters = () => {
        router.get(
            '/users',
            {
                search: search.trim() || undefined,
                role: role === 'all' ? undefined : role,
            },
            {
                preserveState: true,
                replace: true,
            },
        );
    };

    const resetFilters = () => {
        setSearch('');
        setRole('all');
        router.get('/users', {}, { preserveState: true, replace: true });
    };

    return (
        <>
            <Head title="Сотрудники" />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-hidden p-4">
                <div className="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                    <Heading
                        title="Сотрудники"
                        description="Работники магазина и их роли в системе."
                    />
                    <Button asChild>
                        <Link href="/users/create">
                            <Plus className="size-4" />
                            Новый сотрудник
                        </Link>
                    </Button>
                </div>

                <section className="rounded-lg border bg-card p-4">
                    <div className="grid gap-3 lg:grid-cols-[minmax(0,1fr)_240px_auto_auto]">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                onKeyDown={(event) => {
                                    if (event.key === 'Enter') {
                                        applyFilters();
                                    }
                                }}
                                className="pl-9"
                                placeholder="Имя или email"
                            />
                        </div>

                        <Select
                            value={role}
                            onValueChange={(value) =>
                                setRole(value as RoleFilter)
                            }
                        >
                            <SelectTrigger className="w-full">
                                <SelectValue placeholder="Роль" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Все роли</SelectItem>
                                {roles.map((role) => (
                                    <SelectItem
                                        key={role.value}
                                        value={role.value}
                                    >
                                        {role.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Button type="button" onClick={applyFilters}>
                            Применить
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={resetFilters}
                        >
                            Сбросить
                        </Button>
                    </div>
                </section>

                <section className="rounded-lg border bg-card">
                    <div className="flex flex-col gap-2 border-b p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div className="flex items-center gap-2 text-lg font-semibold">
                                <UsersIcon className="size-5 text-muted-foreground" />
                                Работники
                            </div>
                            <p className="text-sm text-muted-foreground">
                                Всего: {users.meta.total}
                            </p>
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[760px] text-sm">
                            <thead className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Имя</th>
                                    <th className="px-4 py-3">Email</th>
                                    <th className="px-4 py-3">Роль</th>
                                    <th className="px-4 py-3">Создан</th>
                                    <th className="px-4 py-3 text-right">
                                        Действия
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {users.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-8 text-center text-muted-foreground"
                                        >
                                            Сотрудники не найдены
                                        </td>
                                    </tr>
                                )}

                                {users.data.map((user) => (
                                    <tr
                                        key={user.id}
                                        className="border-b last:border-0"
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            {user.name}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {user.email}
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge
                                                variant={roleVariant(user.role)}
                                            >
                                                {user.role_label}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {user.created_at}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <Link
                                                    href={`/users/${user.id}/edit`}
                                                >
                                                    <Pencil className="size-4" />
                                                    Изменить
                                                </Link>
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <div className="flex flex-col gap-3 border-t p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="text-sm text-muted-foreground">
                            Показано {users.meta.from ?? 0}-{users.meta.to ?? 0}{' '}
                            из {users.meta.total}
                        </div>
                        <div className="flex gap-2">
                            {users.links.prev ? (
                                <Button variant="outline" size="sm" asChild>
                                    <Link href={users.links.prev}>Назад</Link>
                                </Button>
                            ) : (
                                <Button variant="outline" size="sm" disabled>
                                    Назад
                                </Button>
                            )}

                            <Badge variant="secondary">
                                {users.meta.current_page} /{' '}
                                {users.meta.last_page}
                            </Badge>

                            {users.links.next ? (
                                <Button variant="outline" size="sm" asChild>
                                    <Link href={users.links.next}>Вперед</Link>
                                </Button>
                            ) : (
                                <Button variant="outline" size="sm" disabled>
                                    Вперед
                                </Button>
                            )}
                        </div>
                    </div>
                </section>
            </div>
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Сотрудники',
            href: '/users',
        },
    ],
};
