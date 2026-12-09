import { Menu } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { SidebarBrand, SidebarNav } from './sidebar';
import { CommandPalette } from './command-palette';
import { ThemeToggle } from './theme-toggle';
import { UserMenu } from './user-menu';
import { Breadcrumbs } from './breadcrumbs';
import type { NavItem, User } from '@/types';

export function Topbar({
    nav,
    user,
    schoolName,
}: {
    nav: NavItem[];
    user: User;
    schoolName: string;
}) {
    return (
        <header className="sticky top-0 z-30 flex h-14 items-center gap-2 border-b border-[var(--cp-border)] bg-[var(--cp-bg)]/90 px-4 backdrop-blur sm:px-6">
            <Sheet>
                <SheetTrigger asChild>
                    <Button
                        variant="ghost"
                        size="icon"
                        className="lg:hidden"
                        aria-label="Open navigation"
                    >
                        <Menu className="h-5 w-5" />
                    </Button>
                </SheetTrigger>
                <SheetContent side="left" className="w-72 p-0">
                    <SheetTitle className="sr-only">Navigation</SheetTitle>
                    <SidebarBrand schoolName={schoolName} />
                    <SidebarNav items={nav} />
                </SheetContent>
            </Sheet>

            <div className="hidden lg:block">
                <Breadcrumbs />
            </div>

            <div className="ml-auto flex items-center gap-1">
                <CommandPalette items={nav} />
                <ThemeToggle />
                <UserMenu user={user} />
            </div>
        </header>
    );
}
