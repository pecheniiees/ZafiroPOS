import { usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import type { Organization } from '@/types';

type PageProps = {
    organization?: Organization | null;
};

export default function AppLogo() {
    const { organization } = usePage<PageProps>().props;

    return (
        <>
            <div className="flex aspect-square size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
                <AppLogoIcon className="size-5 fill-current text-white dark:text-black" />
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="mb-0.5 truncate leading-tight font-semibold">
                    Zafiro POS
                </span>
                {organization && (
                    <span className="truncate text-xs text-sidebar-foreground/70">
                        {organization.name}
                    </span>
                )}
            </div>
        </>
    );
}
