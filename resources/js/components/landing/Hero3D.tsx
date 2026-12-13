import { Component, lazy, Suspense, useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import HeroFallback from './HeroFallback';

const HeroScene = lazy(() => import('./HeroScene'));

function webglAvailable(): boolean {
    try {
        const canvas = document.createElement('canvas');
        return Boolean(canvas.getContext('webgl2') ?? canvas.getContext('webgl'));
    } catch {
        return false;
    }
}

function prefersReducedMotion(): boolean {
    return (
        typeof window !== 'undefined' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

function slowConnection(): boolean {
    const connection = (
        navigator as Navigator & {
            connection?: { saveData?: boolean; effectiveType?: string };
        }
    ).connection;
    return (
        connection?.saveData === true ||
        connection?.effectiveType === 'slow-2g' ||
        connection?.effectiveType === '2g'
    );
}

function lowMemoryDevice(): boolean {
    const memory = (navigator as Navigator & { deviceMemory?: number }).deviceMemory;
    return typeof memory === 'number' && memory < 4;
}

class SceneBoundary extends Component<
    { children: ReactNode; fallback: ReactNode },
    { failed: boolean }
> {
    override state = { failed: false };

    static getDerivedStateFromError() {
        return { failed: true };
    }

    override render() {
        return this.state.failed ? this.props.fallback : this.props.children;
    }
}

export default function Hero3D() {
    const [shouldRender, setShouldRender] = useState(false);

    useEffect(() => {
        if (!webglAvailable() || prefersReducedMotion() || slowConnection() || lowMemoryDevice()) {
            return;
        }

        // Load the 3D chunk only after the window load event and browser idle
        // time, so it never competes with first paint or early hydration.
        let idleHandle: number | undefined;
        let usedIdleCallback = false;

        const schedule = () => {
            if (typeof window.requestIdleCallback === 'function') {
                usedIdleCallback = true;
                idleHandle = window.requestIdleCallback(() => setShouldRender(true));
            } else {
                idleHandle = window.setTimeout(() => setShouldRender(true), 1500);
            }
        };

        if (document.readyState === 'complete') {
            schedule();
        } else {
            window.addEventListener('load', schedule, { once: true });
        }

        return () => {
            window.removeEventListener('load', schedule);
            if (idleHandle === undefined) {
                return;
            }
            if (usedIdleCallback && typeof window.cancelIdleCallback === 'function') {
                window.cancelIdleCallback(idleHandle);
            } else {
                window.clearTimeout(idleHandle);
            }
        };
    }, []);

    const fallback = (
        <div className="absolute inset-0 flex items-center justify-center">
            <HeroFallback />
        </div>
    );

    if (!shouldRender) {
        return fallback;
    }

    return (
        <SceneBoundary fallback={fallback}>
            <Suspense fallback={fallback}>
                <div className="absolute inset-0" aria-hidden="true">
                    <HeroScene />
                </div>
            </Suspense>
        </SceneBoundary>
    );
}
