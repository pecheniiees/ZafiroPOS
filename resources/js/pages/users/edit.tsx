import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { UserForm } from '@/components/users/user-form';
import type { ManagedUser, RoleOption } from '@/components/users/user-form';

type Props = {
    user: ManagedUser;
    roles: RoleOption[];
};

export default function UsersEdit({ user, roles }: Props) {
    return (
        <>
            <Head title={`Редактирование: ${user.name}`} />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-hidden p-4">
                <Heading
                    title={user.name}
                    description="Редактирование данных и роли сотрудника."
                />

                <section className="max-w-3xl rounded-lg border bg-card p-4">
                    <UserForm mode="edit" user={user} roles={roles} />
                </section>
            </div>
        </>
    );
}

UsersEdit.layout = {
    breadcrumbs: [
        {
            title: 'Сотрудники',
            href: '/users',
        },
        {
            title: 'Редактирование',
            href: '/users',
        },
    ],
};
