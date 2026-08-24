import { Link, usePage } from '@inertiajs/react';
import { Building2, MessageCircle, ShieldCheck } from 'lucide-react';
import type { PropsWithChildren } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem, PageAccess } from '@/types';

type ProtectedNavItem = NavItem & {
    access?: keyof PageAccess;
};

type PageProps = {
    access?: PageAccess;
};

const sidebarNavItems: ProtectedNavItem[] = [
    {
        title: 'Профиль',
        href: edit(),
        icon: null,
    },
    {
        title: 'Безопасность',
        href: editSecurity(),
        icon: null,
    },
    {
        title: 'Внешний вид',
        href: editAppearance(),
        icon: null,
    },
    {
        title: 'Организация',
        href: '/settings/organization',
        icon: Building2,
        access: 'settings_access',
    },
    {
        title: 'WhatsApp',
        href: '/settings/whatsapp',
        icon: MessageCircle,
        access: 'settings_access',
    },
    {
        title: 'Настройка доступа',
        href: '/settings/access',
        icon: ShieldCheck,
        access: 'settings_access',
    },
];

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { access = {} } = usePage<PageProps>().props;
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const visibleSidebarNavItems = sidebarNavItems.filter(
        (item) => !item.access || access[item.access] !== false,
    );

    return (
        <div className="px-4 py-6">
            <Heading
                title="Настройки"
                description="Профиль, безопасность, организация и доступ к разделам системы"
            />

            <div className="flex flex-col lg:flex-row lg:space-x-12">
                <aside className="w-full max-w-xl lg:w-48">
                    <nav
                        className="flex flex-col space-y-1 space-x-0"
                        aria-label="Settings"
                    >
                        {visibleSidebarNavItems.map((item, index) => (
                            <Button
                                key={`${toUrl(item.href)}-${index}`}
                                size="sm"
                                variant="ghost"
                                asChild
                                className={cn('w-full justify-start', {
                                    'bg-muted': isCurrentOrParentUrl(item.href),
                                })}
                            >
                                <Link href={item.href}>
                                    {item.icon && (
                                        <item.icon className="h-4 w-4" />
                                    )}
                                    {item.title}
                                </Link>
                            </Button>
                        ))}
                    </nav>
                </aside>

                <Separator className="my-6 lg:hidden" />

                <div className="min-w-0 flex-1">
                    <section className="max-w-5xl space-y-12">
                        {children}
                    </section>
                </div>
            </div>
        </div>
    );
}
