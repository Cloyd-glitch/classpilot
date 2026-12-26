import { Component, lazy, Suspense, useCallback, useEffect, useId, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import type { WebGLRenderer } from 'three';
import { Box, RotateCcw } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import type { CampusXRSession } from './campus-xr-controls';

const CampusScene = lazy(() => import('./campus-scene'));
const CampusXRControls = lazy(() =>
    import('./campus-xr-controls').then((module) => ({ default: module.CampusXRControls })),
);

function supportsWebGL(): boolean {
    try {
        const context = document.createElement('canvas').getContext('webgl2');
        if (!context) {
            return false;
        }
        context.getExtension('WEBGL_lose_context')?.loseContext();
        return true;
    } catch {
        return false;
    }
}

class SceneBoundary extends Component<
    { fallback: ReactNode; children: ReactNode },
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

function CampusIllustration() {
    return (
        <svg viewBox="0 0 240 150" className="h-32 w-52" aria-hidden="true">
            <path d="M17 111 116 66 224 106 124 149Z" fill="#cbdcf1" />
            <path d="m45 84 79 29 77-36v31l-77 35-79-29Z" fill="#7fa6d4" />
            <path d="m45 84 79 29 77-36-79-27Z" fill="#3b699d" />
            <path d="m51 74 71-33 73 26-71 34Z" fill="#5c86b8" />
            <path d="m51 74 73 27 71-34-71 26Z" fill="#426fa2" />
            <path d="m104 49 20 7 25-12-20-7Z" fill="#80a7d0" />
            <path d="m104 49 20 7v20l-20-7Z" fill="#9fbce0" />
            <path d="m124 56 25-12v20l-25 12Z" fill="#7199c8" />
            <path
                d="m61 96 12 4v12l-12-4Zm21 8 12 4v12l-12-4Zm54 10 13-6v13l-13 6Zm23-11 13-6v13l-13 6Z"
                fill="#285585"
            />
        </svg>
    );
}

export function CampusPanel() {
    const panelId = useId();
    const viewport = useRef<HTMLDivElement>(null);
    const [open, setOpen] = useState(false);
    const [ready, setReady] = useState(false);
    const [unavailable, setUnavailable] = useState(false);
    const [staticPreview, setStaticPreview] = useState(false);
    const [showGravity, setShowGravity] = useState(false);
    const [reducedMotion, setReducedMotion] = useState(false);
    const [inViewport, setInViewport] = useState(true);
    const [pageVisible, setPageVisible] = useState(true);
    const [renderer, setRenderer] = useState<WebGLRenderer | null>(null);
    const [xrSession, setXRSession] = useState<CampusXRSession | null>(null);
    const onReady = useCallback(() => setReady(true), []);
    const onUnavailable = useCallback(() => setUnavailable(true), []);

    useEffect(() => {
        const preference = window.matchMedia('(prefers-reduced-motion: reduce)');
        const update = () => setReducedMotion(preference.matches);
        update();
        preference.addEventListener('change', update);
        return () => preference.removeEventListener('change', update);
    }, []);

    useEffect(() => {
        if (!open || !viewport.current) {
            return;
        }
        const updatePageVisibility = () => setPageVisible(!document.hidden);
        updatePageVisibility();
        document.addEventListener('visibilitychange', updatePageVisibility);
        const observer =
            typeof IntersectionObserver === 'undefined'
                ? null
                : new IntersectionObserver(([entry]) =>
                      setInViewport(entry?.isIntersecting ?? true),
                  );
        observer?.observe(viewport.current);
        return () => {
            observer?.disconnect();
            document.removeEventListener('visibilitychange', updatePageVisibility);
        };
    }, [open]);

    function togglePanel() {
        if (open) {
            setReady(false);
            setUnavailable(false);
            setStaticPreview(false);
            setShowGravity(false);
            setRenderer(null);
            setXRSession(null);
            setInViewport(true);
        } else {
            const connection = (navigator as Navigator & { connection?: { saveData?: boolean } })
                .connection;
            if (reducedMotion || connection?.saveData) {
                setStaticPreview(true);
            } else if (!supportsWebGL()) {
                setUnavailable(true);
            }
        }
        setOpen(!open);
    }

    function enableInteractive() {
        setStaticPreview(false);
        if (!supportsWebGL()) {
            setUnavailable(true);
        }
    }

    return (
        <Card className="overflow-hidden">
            <div className="flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
                <div>
                    <p className="text-xs font-semibold uppercase tracking-widest text-[var(--cp-primary-text)]">
                        Campus visualization
                    </p>
                    <h2 className="mt-1 text-lg font-semibold tracking-tight text-[var(--cp-text)]">
                        Explore the campus model
                    </h2>
                    <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                        An optional interactive view of a sample school building.
                    </p>
                </div>
                <Button
                    variant="secondary"
                    onClick={togglePanel}
                    aria-expanded={open}
                    aria-controls={panelId}
                >
                    <Box className="h-4 w-4" aria-hidden="true" />
                    {open ? 'Hide 3D campus' : 'View 3D campus'}
                </Button>
            </div>
            {open ? (
                <div id={panelId} className="border-t border-[var(--cp-border)]">
                    <div
                        ref={viewport}
                        className="relative h-72 bg-[var(--cp-surface-muted)] sm:h-96"
                    >
                        {unavailable ? (
                            <div className="absolute inset-0 flex flex-col items-center justify-center text-center">
                                <CampusIllustration />
                                <p
                                    role="status"
                                    className="px-4 text-sm text-[var(--cp-text-muted)]"
                                >
                                    3D is unavailable in this browser. Showing a static
                                    illustration.
                                </p>
                            </div>
                        ) : staticPreview ? (
                            <div className="absolute inset-0 flex flex-col items-center justify-center gap-2 text-center">
                                <CampusIllustration />
                                <p className="px-4 text-sm text-[var(--cp-text-muted)]">
                                    Showing a static campus illustration.
                                </p>
                                <Button size="sm" variant="secondary" onClick={enableInteractive}>
                                    Enable interactive 3D
                                </Button>
                            </div>
                        ) : (
                            <SceneBoundary
                                fallback={
                                    <div className="absolute inset-0 flex flex-col items-center justify-center">
                                        <CampusIllustration />
                                        <p
                                            role="status"
                                            className="text-sm text-[var(--cp-text-muted)]"
                                        >
                                            3D is unavailable. Showing a static illustration.
                                        </p>
                                    </div>
                                }
                            >
                                <Suspense
                                    fallback={
                                        <p
                                            role="status"
                                            className="p-4 text-sm text-[var(--cp-text-muted)]"
                                        >
                                            Loading 3D campus…
                                        </p>
                                    }
                                >
                                    <CampusScene
                                        showGravity={showGravity && !reducedMotion}
                                        onReady={onReady}
                                        onUnavailable={onUnavailable}
                                        onRenderer={setRenderer}
                                        xrSession={xrSession}
                                        active={Boolean(xrSession) || (inViewport && pageVisible)}
                                    />
                                </Suspense>
                                {!ready ? (
                                    <p
                                        role="status"
                                        className="pointer-events-none absolute bottom-3 left-3 text-sm text-[var(--cp-text-muted)]"
                                    >
                                        Loading campus model…
                                    </p>
                                ) : null}
                            </SceneBoundary>
                        )}
                    </div>
                    {ready && !unavailable ? (
                        <div className="flex flex-wrap items-center justify-between gap-3 p-4">
                            <p className="text-sm text-[var(--cp-text-muted)]">
                                Drag to rotate and scroll to zoom.
                            </p>
                            <Button
                                size="sm"
                                variant="secondary"
                                disabled={reducedMotion}
                                onClick={() => setShowGravity((value) => !value)}
                            >
                                <RotateCcw className="h-4 w-4" aria-hidden="true" />
                                {showGravity ? 'Reset gravity demo' : 'Drop a ball'}
                            </Button>
                        </div>
                    ) : null}
                    {ready && !unavailable && renderer && navigator.xr ? (
                        <Suspense fallback={null}>
                            <CampusXRControls renderer={renderer} onSession={setXRSession} />
                        </Suspense>
                    ) : null}
                </div>
            ) : null}
        </Card>
    );
}
