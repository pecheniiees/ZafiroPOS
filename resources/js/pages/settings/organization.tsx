import { Head, useForm } from '@inertiajs/react';
import { Building2, Save } from 'lucide-react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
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
import type { Organization, OrganizationType } from '@/types';

type OrganizationTypeOption = {
    value: OrganizationType;
    label: string;
};

type Props = {
    organization: Organization;
    availableTypes: OrganizationTypeOption[];
};

export default function OrganizationSettings({
    organization,
    availableTypes,
}: Props) {
    const form = useForm<{
        name: string;
        type: OrganizationType;
    }>({
        name: organization.name,
        type: organization.type,
    });

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        form.patch('/settings/organization', {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Настройки организации" />

            <div className="space-y-6">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        variant="small"
                        title="Организация"
                        description="Профиль компании и тип бизнеса, который определяет доступные разделы системы."
                    />
                    <Badge variant="secondary">
                        <Building2 className="size-4" />
                        {organization.type_label}
                    </Badge>
                </div>

                <Card className="border">
                    <CardHeader>
                        <CardTitle className="text-base">
                            Данные организации
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form className="grid gap-5" onSubmit={handleSubmit}>
                            <div className="grid gap-2">
                                <Label htmlFor="name">
                                    Название организации
                                </Label>
                                <Input
                                    id="name"
                                    value={form.data.name}
                                    onChange={(event) =>
                                        form.setData('name', event.target.value)
                                    }
                                    required
                                    autoComplete="organization"
                                />
                                <InputError message={form.errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="type">Тип организации</Label>
                                <Select
                                    value={form.data.type}
                                    onValueChange={(value) =>
                                        form.setData(
                                            'type',
                                            value as OrganizationType,
                                        )
                                    }
                                >
                                    <SelectTrigger id="type" className="w-full">
                                        <SelectValue placeholder="Выберите тип организации" />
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
                                <InputError message={form.errors.type} />
                            </div>

                            <div className="grid gap-3 rounded-lg border bg-muted/20 p-4 text-sm sm:grid-cols-4">
                                <div>
                                    <div className="text-muted-foreground">
                                        Код
                                    </div>
                                    <div className="mt-1 font-medium">
                                        {organization.slug}
                                    </div>
                                </div>
                                <div>
                                    <div className="text-muted-foreground">
                                        Тип
                                    </div>
                                    <div className="mt-1 font-medium">
                                        {organization.type_label}
                                    </div>
                                </div>
                                <div>
                                    <div className="text-muted-foreground">
                                        Тариф
                                    </div>
                                    <div className="mt-1 font-medium">
                                        {organization.plan}
                                    </div>
                                </div>
                                <div>
                                    <div className="text-muted-foreground">
                                        Пробный период до
                                    </div>
                                    <div className="mt-1 font-medium">
                                        {organization.trial_ends_at ?? 'Нет'}
                                    </div>
                                </div>
                            </div>

                            <div>
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                >
                                    <Save className="size-4" />
                                    Сохранить
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

OrganizationSettings.layout = {
    breadcrumbs: [
        {
            title: 'Настройки',
            href: '/settings/organization',
        },
        {
            title: 'Организация',
            href: '/settings/organization',
        },
    ],
};
