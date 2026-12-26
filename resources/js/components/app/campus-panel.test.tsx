import { useEffect } from 'react';
import { act, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { CampusPanel } from './campus-panel';

vi.mock('./campus-scene', () => ({
    default: function MockCampusScene({
        onReady,
        showGravity,
        active,
    }: {
        onReady: () => void;
        showGravity: boolean;
        active: boolean;
    }) {
        useEffect(onReady, [onReady]);
        return (
            <div>{!active ? 'Scene paused' : showGravity ? 'Gravity active' : 'Campus scene'}</div>
        );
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

    it('defaults to a static illustration with reduced motion', async () => {
        setMotionPreference(true);
        vi.spyOn(HTMLCanvasElement.prototype, 'getContext').mockReturnValue({
            getExtension: () => null,
        } as unknown as CanvasRenderingContext2D);
        render(<CampusPanel />);

        await userEvent.click(screen.getByRole('button', { name: 'View 3D campus' }));
        expect(screen.getByText('Showing a static campus illustration.')).toBeInTheDocument();
        await userEvent.click(screen.getByRole('button', { name: 'Enable interactive 3D' }));
        expect(await screen.findByRole('button', { name: 'Drop a ball' })).toBeDisabled();
    });

    it('pauses the scene outside the viewport and resumes it when visible', async () => {
        setMotionPreference(false);
        vi.spyOn(HTMLCanvasElement.prototype, 'getContext').mockReturnValue({
            getExtension: () => null,
        } as unknown as CanvasRenderingContext2D);
        let notify: IntersectionObserverCallback | undefined;
        vi.stubGlobal(
            'IntersectionObserver',
            class {
                constructor(callback: IntersectionObserverCallback) {
                    notify = callback;
                }
                observe = vi.fn();
                disconnect = vi.fn();
            },
        );
        render(<CampusPanel />);
        await userEvent.click(screen.getByRole('button', { name: 'View 3D campus' }));
        expect(await screen.findByText('Campus scene')).toBeInTheDocument();
        act(() =>
            notify?.(
                [{ isIntersecting: false } as IntersectionObserverEntry],
                {} as IntersectionObserver,
            ),
        );
        expect(screen.getByText('Scene paused')).toBeInTheDocument();
        act(() =>
            notify?.(
                [{ isIntersecting: true } as IntersectionObserverEntry],
                {} as IntersectionObserver,
            ),
        );
        expect(screen.getByText('Campus scene')).toBeInTheDocument();
    });
});
