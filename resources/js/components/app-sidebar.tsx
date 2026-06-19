import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    ChartNoAxesColumn,
    FolderGit2,
    LayoutGrid,
    Settings,
    ShoppingCart,
    User,
    Warehouse,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem, PageAccess } from '@/types';

type ProtectedNavItem = NavItem & {
    access?: keyof PageAccess;
};

type PageProps = {
    access?: PageAccess;
};

const mainNavItems: ProtectedNavItem[] = [
    {
        title: 'Админпанель',
        href: dashboard(),
        icon: LayoutGrid,
        access: 'dashboard',
    },
    {
        title: 'Сотрудники',
        href: '/users',
        icon: User,
        access: 'users',
    },
    {
        title: 'Касса',
        href: '/pos',
        icon: ShoppingCart,
        access: 'pos',
    },
    {
        title: 'Склад',
        href: '/warehouse',
        icon: Warehouse,
        access: 'warehouse',
    },
    {
        title: 'Отчеты',
        href: '/reports/sales',
        icon: ChartNoAxesColumn,
        access: 'reports_sales',
    },
    {
        title: 'Настройки',
        href: '/settings/access',
        icon: Settings,
        access: 'settings_access',
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    const { access = {} } = usePage<PageProps>().props;
    const visibleMainNavItems = mainNavItems.filter(
        (item) => !item.access || access[item.access] !== false,
    );

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={visibleMainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
