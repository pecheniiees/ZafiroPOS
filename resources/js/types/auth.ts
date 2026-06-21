export type User = {
    id: number;
    organization_id?: number | null;
    name: string;
    email: string;
    role: 'platform_admin' | 'administrator' | 'cashier' | 'manager';
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type OrganizationType = 'retail' | 'clothing_store' | 'cafe';

export type Organization = {
    id: number;
    name: string;
    slug: string;
    type: OrganizationType;
    type_label: string;
    plan: string;
    status: string;
    status_label?: string;
    trial_ends_at: string | null;
};

export type Auth = {
    user: User;
};

export type PageAccess = {
    dashboard?: boolean;
    pos?: boolean;
    warehouse?: boolean;
    reports_sales?: boolean;
    users?: boolean;
    settings_access?: boolean;
    cafe_menu_cards?: boolean;
    cafe_recipe_costing?: boolean;
    cafe_floor_plan?: boolean;
    clothing_assortment?: boolean;
    clothing_sizes?: boolean;
    clothing_collections?: boolean;
};

/* @chisel-passkeys */
export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};
/* @end-chisel-passkeys */

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
