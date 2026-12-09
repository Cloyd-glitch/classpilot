import {
    BookOpen,
    Calendar,
    CreditCard,
    FileText,
    GraduationCap,
    Home,
    LayoutDashboard,
    Megaphone,
    School,
    ScrollText,
    Settings,
    UserPlus,
    Users,
    type LucideIcon,
} from 'lucide-react';

const icons: Record<string, LucideIcon> = {
    'layout-dashboard': LayoutDashboard,
    home: Home,
    calendar: Calendar,
    megaphone: Megaphone,
    'book-open': BookOpen,
    users: Users,
    'file-text': FileText,
    'graduation-cap': GraduationCap,
    'user-plus': UserPlus,
    'scroll-text': ScrollText,
    settings: Settings,
    'credit-card': CreditCard,
    school: School,
};

export function navIcon(name: string): LucideIcon {
    return icons[name] ?? LayoutDashboard;
}
