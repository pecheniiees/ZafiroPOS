import { Head, router, useForm } from '@inertiajs/react';
import { Building2, Pencil, Power, PowerOff, Save } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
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
import type { OrganizationType } from '@/types';

type OrganizationStatus = 'trialing' | 'active' | 'suspended';

type Option<T extends string = string> = {
    value: T;
    label: string;
};

type AdminOrganization = {
    id: number;
    name: string;
    slug: string;
    type: OrganizationType;
    type_label: string;
    plan: string;
    status: OrganizationStatus;
    status_label: string;
    trial_ends_at: string | null;
    users_count: number;
    created_at: string | null;
};

type Props = {
    organizations: AdminOrganization[];
    availableTypes: Option<OrganizationType>[];
    availableStatuses: Option<OrganizationStatus>[];
};

function statusVariant(status: OrganizationStatus) {
    return status === 'suspended' ? 'destructive' : 'secondary';
}

export default function AdminOrganizations({
    organizations,
    availableTypes,
    availableStatuses,
}: Props) {
    const [selectedOrganization, setSelectedOrganization] =
        useState<AdminOrganization | null>(organizations[0] ?? null);

    const createForm = useForm<{
        name: string;
        type: OrganizationType;
        status: OrganizationStatus;
        admin_name: string;
        admin_email: string;
        admin_password: string;
    }>({
        name: '',
        type: 'retail',
        status: 'active',
        admin_name: '',
        admin_email: '',
        admin_password: '',
    });

    const editForm = useForm<{
        name: string;
        type: OrganizationType;
        status: OrganizationStatus;
    }>({
        name: selectedOrganization?.name ?? '',
        type: selectedOrganization?.type ?? 'retail',
        status: selectedOrganization?.status ?? 'active',
    });

    const selectOrganization = (organization: AdminOrganization) => {
        setSelectedOrganization(organization);
        editForm.setData({
            name: organization.name,
            type: organization.type,
            status: organization.status,
        });
        editForm.clearErrors();
    };

    const submitCreate = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        createForm.post('/admin/organizations', {
            preserveScroll: true,
            onSuccess: () =>
                createForm.reset(
                    'name',
                    'admin_name',
                    'admin_email',
                    'admin_password',
                ),
        });
    };

    const submitEdit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!selectedOrganization) {
            return;
        }

        editForm.patch(`/admin/organizations/${selectedOrganization.id}`, {
            preserveScroll: true,
        });
    };

    const toggleOrganization = (organization: AdminOrganization) => {
        const action =
            organization.status === 'suspended' ? 'enable' : 'disable';

        router.patch(`/admin/organizations/${organization.id}/${action}`, {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Организации" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-hidden p-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Организации"
                        description="Создание, настройка и включение организаций платформы."
                    />
                    <Badge variant="secondary">
                        <Building2 className="size-4" />
                        {organizations.length} организаций
                    </Badge>
                </div>

                <div className="grid gap-4 xl:grid-cols-[380px_1fr]">
                    <Card className="border">
                        <CardHeader>
                            <CardTitle className="text-base">
                                Новая организация
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form
                                className="grid gap-4"
                                onSubmit={submitCreate}
                            >
                                <div className="grid gap-2">
                                    <Label htmlFor="name">
                                        Название организации
                                    </Label>
                                    <Input
                                        id="name"
                                        value={createForm.data.name}
                                        onChange={(event) =>
                                            createForm.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <InputError
                                        message={createForm.errors.name}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="type">Тип</Label>
                                    <Select
                                        value={createForm.data.type}
                                        onValueChange={(value) =>
                                            createForm.setData(
                                                'type',
                                                value as OrganizationType,
                                            )
                                        }
                                    >
                                        <SelectTrigger
                                            id="type"
                                            className="w-full"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {availableTypes.map((type) => (
                                                <SelectItem
                                                    key={type.value}
                                                    value={type.value}
                                                >
                                                    {type.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={createForm.errors.type}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="status">Статус</Label>
                                    <Select
                                        value={createForm.data.status}
                                        onValueChange={(value) =>
                                            createForm.setData(
                                                'status',
                                                value as OrganizationStatus,
                                            )
                                        }
                                    >
                                        <SelectTrigger
                                            id="status"
                                            className="w-full"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {availableStatuses.map((status) => (
                                                <SelectItem
                                                    key={status.value}
                                                    value={status.value}
                                                >
                                                    {status.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={createForm.errors.status}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="admin_name">
                                        Администратор
                                    </Label>
                                    <Input
                                        id="admin_name"
                                        value={createForm.data.admin_name}
                                        onChange={(event) =>
                                            createForm.setData(
                                                'admin_name',
                                                event.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <InputError
                                        message={createForm.errors.admin_name}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="admin_email">Email</Label>
                                    <Input
                                        id="admin_email"
                                        type="email"
                                        value={createForm.data.admin_email}
                                        onChange={(event) =>
                                            createForm.setData(
                                                'admin_email',
                                                event.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <InputError
                                        message={createForm.errors.admin_email}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="admin_password">
                                        Пароль
                                    </Label>
                                    <PasswordInput
                                        id="admin_password"
                                        value={createForm.data.admin_password}
                                        onChange={(event) =>
                                            createForm.setData(
                                                'admin_password',
                                                event.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <InputError
                                        message={
                                            createForm.errors.admin_password
                                        }
                                    />
                                </div>

                                <Button
                                    type="submit"
                                    disabled={createForm.processing}
                                >
                                    <Save className="size-4" />
                                    Создать
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <div className="grid gap-4">
                        <Card className="border">
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Список организаций
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="overflow-x-auto">
                                <table className="w-full min-w-[860px] text-sm">
                                    <thead className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                                        <tr>
                                            <th className="px-4 py-3">
                                                Организация
                                            </th>
                                            <th className="px-4 py-3">Тип</th>
                                            <th className="px-4 py-3">
                                                Пользователи
                                            </th>
                                            <th className="px-4 py-3">
                                                Статус
                                            </th>
                                            <th className="px-4 py-3 text-right">
                                                Действия
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {organizations.length === 0 ? (
                                            <tr>
                                                <td
                                                    colSpan={5}
                                                    className="px-4 py-8 text-center text-muted-foreground"
                                                >
                                                    Организаций пока нет.
                                                </td>
                                            </tr>
                                        ) : (
                                            organizations.map(
                                                (organization) => (
                                                    <tr
                                                        key={organization.id}
                                                        className="border-b last:border-0"
                                                    >
                                                        <td className="px-4 py-3">
                                                            <div className="font-medium">
                                                                {
                                                                    organization.name
                                                                }
                                                            </div>
                                                            <div className="mt-1 font-mono text-xs text-muted-foreground">
                                                                {
                                                                    organization.slug
                                                                }
                                                            </div>
                                                        </td>
                                                        <td className="px-4 py-3">
                                                            {
                                                                organization.type_label
                                                            }
                                                        </td>
                                                        <td className="px-4 py-3">
                                                            {
                                                                organization.users_count
                                                            }
                                                        </td>
                                                        <td className="px-4 py-3">
                                                            <Badge
                                                                variant={statusVariant(
                                                                    organization.status,
                                                                )}
                                                            >
                                                                {
                                                                    organization.status_label
                                                                }
                                                            </Badge>
                                                        </td>
                                                        <td className="px-4 py-3">
                                                            <div className="flex justify-end gap-2">
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() =>
                                                                        selectOrganization(
                                                                            organization,
                                                                        )
                                                                    }
                                                                >
                                                                    <Pencil className="size-4" />
                                                                    Изменить
                                                                </Button>
                                                                <Button
                                                                    type="button"
                                                                    variant={
                                                                        organization.status ===
                                                                        'suspended'
                                                                            ? 'secondary'
                                                                            : 'destructive'
                                                                    }
                                                                    size="sm"
                                                                    onClick={() =>
                                                                        toggleOrganization(
                                                                            organization,
                                                                        )
                                                                    }
                                                                >
                                                                    {organization.status ===
                                                                    'suspended' ? (
                                                                        <Power className="size-4" />
                                                                    ) : (
                                                                        <PowerOff className="size-4" />
                                                                    )}
                                                                    {organization.status ===
                                                                    'suspended'
                                                                        ? 'Включить'
                                                                        : 'Выключить'}
                                                                </Button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                ),
                                            )
                                        )}
                                    </tbody>
                                </table>
                            </CardContent>
                        </Card>

                        <Card className="border">
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Редактирование
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                {selectedOrganization ? (
                                    <form
                                        className="grid gap-4 md:grid-cols-[1fr_220px_220px_auto]"
                                        onSubmit={submitEdit}
                                    >
                                        <div className="grid gap-2">
                                            <Label htmlFor="edit_name">
                                                Название
                                            </Label>
                                            <Input
                                                id="edit_name"
                                                value={editForm.data.name}
                                                onChange={(event) =>
                                                    editForm.setData(
                                                        'name',
                                                        event.target.value,
                                                    )
                                                }
                                                required
                                            />
                                            <InputError
                                                message={editForm.errors.name}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="edit_type">
                                                Тип
                                            </Label>
                                            <Select
                                                value={editForm.data.type}
                                                onValueChange={(value) =>
                                                    editForm.setData(
                                                        'type',
                                                        value as OrganizationType,
                                                    )
                                                }
                                            >
                                                <SelectTrigger
                                                    id="edit_type"
                                                    className="w-full"
                                                >
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {availableTypes.map(
                                                        (type) => (
                                                            <SelectItem
                                                                key={type.value}
                                                                value={
                                                                    type.value
                                                                }
                                                            >
                                                                {type.label}
                                                            </SelectItem>
                                                        ),
                                                    )}
                                                </SelectContent>
                                            </Select>
                                            <InputError
                                                message={editForm.errors.type}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="edit_status">
                                                Статус
                                            </Label>
                                            <Select
                                                value={editForm.data.status}
                                                onValueChange={(value) =>
                                                    editForm.setData(
                                                        'status',
                                                        value as OrganizationStatus,
                                                    )
                                                }
                                            >
                                                <SelectTrigger
                                                    id="edit_status"
                                                    className="w-full"
                                                >
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {availableStatuses.map(
                                                        (status) => (
                                                            <SelectItem
                                                                key={
                                                                    status.value
                                                                }
                                                                value={
                                                                    status.value
                                                                }
                                                            >
                                                                {status.label}
                                                            </SelectItem>
                                                        ),
                                                    )}
                                                </SelectContent>
                                            </Select>
                                            <InputError
                                                message={editForm.errors.status}
                                            />
                                        </div>

                                        <div className="flex items-end">
                                            <Button
                                                type="submit"
                                                disabled={editForm.processing}
                                            >
                                                <Save className="size-4" />
                                                Сохранить
                                            </Button>
                                        </div>
                                    </form>
                                ) : (
                                    <div className="rounded-lg border border-dashed p-6 text-sm text-muted-foreground">
                                        Выберите организацию из списка.
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </>
    );
}

AdminOrganizations.layout = {
    breadcrumbs: [
        {
            title: 'Главный администратор',
            href: '/admin/organizations',
        },
        {
            title: 'Организации',
            href: '/admin/organizations',
        },
    ],
};
