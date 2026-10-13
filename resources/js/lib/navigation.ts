import {
    CalendarDays,
    FileText,
    HeartPulse,
    ListTodo,
    NotebookPen,
    Plane,
    Settings,
    Sun,
    Users,
} from '@lucide/vue';
import type { NavItem } from '@/types';

/**
 * Primary navigation. Titles are English translation keys. Items flagged
 * `mobile` appear in the bottom bar on small screens; the rest live in the
 * slide-out menu.
 */
export const primaryNavigation: NavItem[] = [
    { title: 'Today', href: '/today', icon: Sun, mobile: true },
    { title: 'Calendar', href: '/calendar', icon: CalendarDays, mobile: true },
    { title: 'Tasks', href: '/tasks', icon: ListTodo, mobile: true },
    { title: 'Health', href: '/health', icon: HeartPulse },
    { title: 'Trips', href: '/trips', icon: Plane },
    { title: 'Life', href: '/life', icon: Users },
    { title: 'Documents', href: '/documents', icon: FileText },
    { title: 'Memory', href: '/memory', icon: NotebookPen },
];

export const secondaryNavigation: NavItem[] = [
    { title: 'Settings', href: '/settings', icon: Settings },
];
