import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    Building2,
    Calculator,
    ChartNoAxesColumn,
    ChefHat,
    FolderGit2,
    LayoutGrid,
    Map,
    MessageCircle,
    Ruler,
    Settings,
    Shirt,
    ShoppingCart,
    Tags,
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
import type { Auth, NavItem, OrganizationType, PageAccess } from '@/types';

type ProtectedNavItem = NavItem & {
    access?: keyof PageAccess;
    organizationTypes?: OrganizationType[];
};

type PageProps = {
    auth: Auth;
    access?: PageAccess;
    organization?: {
        type: OrganizationType;
    } | null;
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
        title: 'Карточки блюд',
        href: '/cafe/menu-cards',
        icon: ChefHat,
        access: 'cafe_menu_cards',
        organizationTypes: ['cafe'],
    },
    {
        title: 'Калькуляция',
        href: '/cafe/recipe-costing',
        icon: Calculator,
        access: 'cafe_recipe_costing',
        organizationTypes: ['cafe'],
    },
    {
        title: 'Карта зала',
        href: '/cafe/floor-plan',
        icon: Map,
        access: 'cafe_floor_plan',
        organizationTypes: ['cafe'],
    },
    {
        title: 'Ассортимент',
        href: '/clothing/assortment',
        icon: Shirt,
        access: 'clothing_assortment',
        organizationTypes: ['clothing_store'],
    },
    {
        title: 'Размеры',
        href: '/clothing/sizes',
        icon: Ruler,
        access: 'clothing_sizes',
        organizationTypes: ['clothing_store'],
    },
    {
        title: 'Коллекции',
        href: '/clothing/collections',
        icon: Tags,
        access: 'clothing_collections',
        organizationTypes: ['clothing_store'],
    },
    {
        title: 'WhatsApp',
        href: '/whatsapp',
        icon: MessageCircle,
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

const platformAdminNavItems: NavItem[] = [
    {
        title: 'Организации',
        href: '/admin/organizations',
        icon: Building2,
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
    const {
        auth,
        access = {},
        organization = null,
    } = usePage<PageProps>().props;
    const organizationType = organization?.type;
    const visibleMainNavItems =
        auth.user.role === 'platform_admin'
            ? platformAdminNavItems
            : mainNavItems.filter((item) => {
                  const hasPageAccess =
                      !item.access || access[item.access] !== false;
                  const matchesOrganizationType =
                      !item.organizationTypes ||
                      (organizationType !== undefined &&
                          item.organizationTypes.includes(organizationType));

                  return hasPageAccess && matchesOrganizationType;
              });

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
