import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { EmptyState, StatCard } from './feedback';
import { navIcon } from './nav-icons';

describe('StatCard', () => {
    it('renders label, value, and hint', () => {
        render(<StatCard label="Active Members" value={42} hint="Timezone: UTC" />);

        expect(screen.getByText('Active Members')).toBeInTheDocument();
        expect(screen.getByText('42')).toBeInTheDocument();
        expect(screen.getByText('Timezone: UTC')).toBeInTheDocument();
    });
});

describe('EmptyState', () => {
    it('renders title and description without an action', () => {
        render(<EmptyState title="Nothing here" description="No items yet." />);

        expect(screen.getByText('Nothing here')).toBeInTheDocument();
        expect(screen.getByText('No items yet.')).toBeInTheDocument();
    });
});

describe('navIcon', () => {
    it('falls back to the dashboard icon for unknown names', () => {
        expect(navIcon('does-not-exist')).toBe(navIcon('layout-dashboard'));
    });
});
