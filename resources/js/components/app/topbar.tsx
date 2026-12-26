import { useState } from 'react';
import { Menu } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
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
    const [isNavigationOpen, setNavigationOpen] = useState(false);

    return (
        <header className="sticky top-0 z-30 flex h-16 items-center gap-2 border-b border-[var(--cp-border)] bg-[var(--cp-surface)]/90 px-4 backdrop-blur sm:px-6">
            <Sheet open={isNavigationOpen} onOpenChange={setNavigationOpen}>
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
                <SheetContent side="left" className="flex w-72 flex-col p-0">
                    <SheetTitle className="sr-only">Navigation</SheetTitle>
                    <SheetDescription className="sr-only">Browse school pages</SheetDescription>
                    <SidebarBrand schoolName={schoolName} className="pr-12" />
                    <SidebarNav items={nav} onNavigate={() => setNavigationOpen(false)} />
                </SheetContent>
            </Sheet>

            <span className="min-w-0 truncate text-sm font-semibold text-[var(--cp-text)] lg:hidden">
                {schoolName}
            </span>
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
