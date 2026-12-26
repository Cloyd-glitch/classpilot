import { useEffect } from 'react';
import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { CampusPanel } from './campus-panel';

vi.mock('./campus-scene', () => ({
    default: function MockCampusScene({
        onReady,
        showGravity,
    }: {
        onReady: () => void;
        showGravity: boolean;
    }) {
        useEffect(onReady, [onReady]);
        return <div>{showGravity ? 'Gravity active' : 'Campus scene'}</div>;
    },
}));

function setMotionPreference(matches: boolean) {
    vi.stubGlobal('matchMedia', () => ({
        matches,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
    }));
}

afterEach(() => {
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
});

describe('CampusPanel', () => {
    it('shows a static illustration when WebGL is unavailable', async () => {
        setMotionPreference(false);
        vi.spyOn(HTMLCanvasElement.prototype, 'getContext').mockReturnValue(null);
        render(<CampusPanel />);

        await userEvent.click(screen.getByRole('button', { name: 'View 3D campus' }));

        expect(screen.getByRole('status')).toHaveTextContent('3D is unavailable');
        expect(screen.queryByText('Campus scene')).not.toBeInTheDocument();
    });

    it('loads the scene on demand and removes it when closed', async () => {
        setMotionPreference(false);
        vi.spyOn(HTMLCanvasElement.prototype, 'getContext').mockReturnValue({
            getExtension: () => null,
        } as unknown as CanvasRenderingContext2D);
        render(<CampusPanel />);

        expect(screen.queryByText('Campus scene')).not.toBeInTheDocument();
        await userEvent.click(screen.getByRole('button', { name: 'View 3D campus' }));
        expect(await screen.findByText('Campus scene')).toBeInTheDocument();
        await userEvent.click(await screen.findByRole('button', { name: 'Drop a ball' }));
        expect(screen.getByText('Gravity active')).toBeInTheDocument();
        await userEvent.click(screen.getByRole('button', { name: 'Hide 3D campus' }));
        expect(screen.queryByText('Gravity active')).not.toBeInTheDocument();
    });

    it('disables the gravity demo when reduced motion is requested', async () => {
        setMotionPreference(true);
        vi.spyOn(HTMLCanvasElement.prototype, 'getContext').mockReturnValue({
            getExtension: () => null,
        } as unknown as CanvasRenderingContext2D);
        render(<CampusPanel />);

        await userEvent.click(screen.getByRole('button', { name: 'View 3D campus' }));
        expect(await screen.findByRole('button', { name: 'Drop a ball' })).toBeDisabled();
    });
});
