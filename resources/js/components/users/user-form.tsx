import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export type UserRole = 'administrator' | 'cashier' | 'manager';

export type RoleOption = {
    value: UserRole;
    label: string;
};

export type ManagedUser = {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    role_label: string;
    created_at: string | null;
};

type UserFormData = {
    name: string;
    email: string;
    role: UserRole;
    password: string;
    password_confirmation: string;
};

type Props = {
    mode: 'create' | 'edit';
    roles: RoleOption[];
    user?: ManagedUser;
};

export function UserForm({ mode, roles, user }: Props) {
    const form = useForm<UserFormData>({
        name: user?.name ?? '',
        email: user?.email ?? '',
        role: user?.role ?? roles[0]?.value ?? 'cashier',
        password: '',
        password_confirmation: '',
    });

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (mode === 'create') {
            form.post('/users');

            return;
        }

        if (!user) {
            return;
        }

        form.patch(`/users/${user.id}`);
    };

    return (
        <form className="grid gap-5" onSubmit={handleSubmit}>
            <div className="grid gap-2">
                <Label htmlFor="name">Имя</Label>
                <Input
                    id="name"
                    value={form.data.name}
                    onChange={(event) =>
                        form.setData('name', event.target.value)
                    }
                    required
                    autoComplete="name"
                />
                <InputError message={form.errors.name} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="email">Email</Label>
                <Input
                    id="email"
                    type="email"
                    value={form.data.email}
                    onChange={(event) =>
                        form.setData('email', event.target.value)
                    }
                    required
                    autoComplete="username"
                />
                <InputError message={form.errors.email} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="role">Роль</Label>
                <Select
                    value={form.data.role}
                    onValueChange={(value) =>
                        form.setData('role', value as UserRole)
                    }
                >
                    <SelectTrigger id="role" className="w-full">
                        <SelectValue placeholder="Выберите роль" />
                    </SelectTrigger>
                    <SelectContent>
                        {roles.map((role) => (
                            <SelectItem key={role.value} value={role.value}>
                                {role.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <InputError message={form.errors.role} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="password">
                    {mode === 'create' ? 'Пароль' : 'Новый пароль'}
                </Label>
                <Input
                    id="password"
                    type="password"
                    value={form.data.password}
                    onChange={(event) =>
                        form.setData('password', event.target.value)
                    }
                    required={mode === 'create'}
                    autoComplete="new-password"
                />
                <InputError message={form.errors.password} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="password_confirmation">
                    Подтверждение пароля
                </Label>
                <Input
                    id="password_confirmation"
                    type="password"
                    value={form.data.password_confirmation}
                    onChange={(event) =>
                        form.setData(
                            'password_confirmation',
                            event.target.value,
                        )
                    }
                    required={mode === 'create'}
                    autoComplete="new-password"
                />
            </div>

            <div className="flex flex-wrap gap-2">
                <Button type="submit" disabled={form.processing}>
                    <Save className="size-4" />
                    Сохранить
                </Button>
                <Button type="button" variant="outline" asChild>
                    <Link href="/users">
                        <ArrowLeft className="size-4" />
                        Назад
                    </Link>
                </Button>
            </div>
        </form>
    );
}
