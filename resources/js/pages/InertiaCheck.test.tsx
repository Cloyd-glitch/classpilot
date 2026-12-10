import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import InertiaCheck from './InertiaCheck';

const baseProps = {
    auth: { user: { id: 1, name: 'Test Teacher', email: 't@example.com', role: 'teacher' } },
    school: { id: 1, name: 'Test School' },
    nav: [],
    billing: { warning: false, url: null },
    flash: {},
};

describe('InertiaCheck', () => {
    it('renders shared props', () => {
        render(<InertiaCheck {...baseProps} />);

        expect(screen.getByRole('heading')).toHaveTextContent(
            'Inertia + React scaffold is working',
        );
        expect(screen.getByText('Test Teacher')).toBeInTheDocument();
        expect(screen.getByText('Test School')).toBeInTheDocument();
    });

    it('handles a guest user', () => {
        render(<InertiaCheck {...baseProps} auth={{ user: null }} school={null} />);

        expect(screen.getByText('guest')).toBeInTheDocument();
        expect(screen.getAllByText('none')).toHaveLength(2);
    });
});
