import type { AnchorHTMLAttributes } from 'react';
import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vitest';
import { SidebarNav } from './sidebar';

const page = vi.hoisted(() => ({ url: '/academics/classes?term=1' }));

vi.mock('@inertiajs/react', () => ({
    usePage: () => page,
    Link: (props: AnchorHTMLAttributes<HTMLAnchorElement>) => (
        <a
            {...props}
            onClick={(event) => {
                event.preventDefault();
                props.onClick?.(event);
            }}
        />
    ),
}));

const items = [
    { label: 'Academics', href: '/academics', icon: 'book-open' },
    { label: 'Classes', href: '/academics/classes', icon: 'graduation-cap' },
    { label: 'Students', href: '/students', icon: 'users' },
];

describe('SidebarNav', () => {
    it('marks only the most specific matching page when the URL has a query', () => {
        render(<SidebarNav items={items} />);

        expect(screen.getByRole('link', { name: 'Classes' })).toHaveAttribute(
            'aria-current',
            'page',
        );
        expect(screen.getByRole('link', { name: 'Academics' })).not.toHaveAttribute('aria-current');
    });

    it('calls the navigation callback when a link is selected', async () => {
        const onNavigate = vi.fn();
        render(<SidebarNav items={items} onNavigate={onNavigate} />);

        await userEvent.click(screen.getByRole('link', { name: 'Students' }));

        expect(onNavigate).toHaveBeenCalledOnce();
    });
});
