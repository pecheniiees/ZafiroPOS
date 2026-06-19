import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { UserForm } from '@/components/users/user-form';
import type { RoleOption } from '@/components/users/user-form';

type Props = {
    roles: RoleOption[];
};

export default function UsersCreate({ roles }: Props) {
    return (
        <>
            <Head title="Новый сотрудник" />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-hidden p-4">
                <Heading
                    title="Новый сотрудник"
                    description="Создание учетной записи работника магазина."
                />

                <section className="max-w-3xl rounded-lg border bg-card p-4">
                    <UserForm mode="create" roles={roles} />
                </section>
            </div>
        </>
    );
}

UsersCreate.layout = {
    breadcrumbs: [
        {
            title: 'Сотрудники',
            href: '/users',
        },
        {
            title: 'Новый сотрудник',
            href: '/users/create',
        },
    ],
};
