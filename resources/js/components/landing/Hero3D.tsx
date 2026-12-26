import { Component, lazy, Suspense, useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import HeroFallback from './HeroFallback';

const HeroScene = lazy(() => import('./HeroScene'));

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
    const container = useRef<HTMLDivElement>(null);
    const [enabled, setEnabled] = useState(false);
    const [visible, setVisible] = useState(true);
    const [reducedMotion, setReducedMotion] = useState(false);
    const [unavailable, setUnavailable] = useState(false);

    useEffect(() => {
        const preference = window.matchMedia('(prefers-reduced-motion: reduce)');
        const update = () => setReducedMotion(preference.matches);
        update();
        preference.addEventListener('change', update);
        return () => preference.removeEventListener('change', update);
    }, []);

    useEffect(() => {
        if (!container.current) {
            return;
        }
        const update = () => setVisible(!document.hidden);
        let intersecting = true;
        const observer =
            typeof IntersectionObserver === 'undefined'
                ? null
                : new IntersectionObserver(([entry]) => {
                      intersecting = entry?.isIntersecting ?? true;
                      setVisible(intersecting && !document.hidden);
                  });
        const handleVisibility = () => setVisible(intersecting && !document.hidden);
        observer?.observe(container.current);
        document.addEventListener('visibilitychange', handleVisibility);
        update();
        return () => {
            observer?.disconnect();
            document.removeEventListener('visibilitychange', handleVisibility);
        };
    }, []);

    function toggleScene() {
        if (enabled) {
            setEnabled(false);
            return;
        }
        try {
            const context = document.createElement('canvas').getContext('webgl2');
            if (!context) {
                setUnavailable(true);
                return;
            }
            context.getExtension('WEBGL_lose_context')?.loseContext();
            setUnavailable(false);
            setEnabled(true);
        } catch {
            setUnavailable(true);
        }
    }

    const fallback = <HeroFallback />;

    return (
        <div ref={container} className="absolute inset-0">
            <div className="absolute inset-0 flex items-center justify-center">
                {enabled && visible && !reducedMotion ? (
                    <SceneBoundary fallback={fallback}>
                        <Suspense fallback={fallback}>
                            <div className="absolute inset-0" aria-hidden="true">
                                <HeroScene />
                            </div>
                        </Suspense>
                    </SceneBoundary>
                ) : (
                    fallback
                )}
            </div>
            {!reducedMotion ? (
                <div className="absolute bottom-0 right-0 flex flex-col items-end gap-1">
                    <Button
                        size="sm"
                        variant="secondary"
                        onClick={toggleScene}
                        aria-pressed={enabled}
                    >
                        {enabled ? 'Hide 3D illustration' : 'Show 3D illustration'}
                    </Button>
                    {unavailable ? (
                        <p role="status" className="text-xs text-[var(--cp-text-muted)]">
                            3D is unavailable.
                        </p>
                    ) : null}
                </div>
            ) : null}
        </div>
    );
}
