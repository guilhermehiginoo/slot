import { Link } from '@inertiajs/react';
import { X } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Button } from '@/components/ui/button';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    useSidebar,
} from '@/components/ui/sidebar';
import { useNavSpace } from '@/hooks/use-nav-space';
import { dashboard } from '@/routes';

export function AppSidebar() {
    const { groups } = useNavSpace();
    const { isMobile, setOpenMobile } = useSidebar();

    return (
        <Sidebar collapsible="offcanvas" className="border-sidebar-border">
            <SidebarHeader className="flex-row items-start justify-between gap-3 px-3.5 pt-6 pb-0">
                <Link
                    href={dashboard()}
                    prefetch
                    onClick={() => setOpenMobile(false)}
                    className="flex items-center gap-3"
                >
                    <AppLogo />
                </Link>
                {isMobile && (
                    <Button
                        variant="ghost"
                        size="icon"
                        className="size-11 [&_svg]:size-5!"
                        onClick={() => setOpenMobile(false)}
                        aria-label="Fechar menu"
                    >
                        <X />
                    </Button>
                )}
            </SidebarHeader>

            <SidebarContent className="gap-8 px-3.5 pt-6">
                {groups.map((group) => (
                    <NavMain
                        key={group.label}
                        label={group.label}
                        items={group.items}
                    />
                ))}
            </SidebarContent>

            <SidebarFooter className="px-3.5 pb-6">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
