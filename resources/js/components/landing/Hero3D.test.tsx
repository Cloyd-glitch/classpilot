import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';
import Hero3D from './Hero3D';

vi.mock('./HeroScene', () => ({ default: () => <div>Interactive illustration</div> }));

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

describe('Hero3D', () => {
    it('loads the illustration only after the visitor opts in', async () => {
        setMotionPreference(false);
        vi.spyOn(HTMLCanvasElement.prototype, 'getContext').mockReturnValue({
            getExtension: () => null,
        } as unknown as CanvasRenderingContext2D);
        render(<Hero3D />);

        expect(screen.queryByText('Interactive illustration')).not.toBeInTheDocument();
        await userEvent.click(screen.getByRole('button', { name: 'Show 3D illustration' }));
        expect(await screen.findByText('Interactive illustration')).toBeInTheDocument();
        await userEvent.click(screen.getByRole('button', { name: 'Hide 3D illustration' }));
        expect(screen.queryByText('Interactive illustration')).not.toBeInTheDocument();
    });

    it('keeps the static illustration for reduced motion', () => {
        setMotionPreference(true);
        render(<Hero3D />);

        expect(
            screen.queryByRole('button', { name: 'Show 3D illustration' }),
        ).not.toBeInTheDocument();
    });
});
