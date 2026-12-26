import { useEffect, useRef, useState } from 'react';
import type { WebGLRenderer } from 'three';
import type { CampusXRMode } from './campus-scene';
import { Button } from '@/components/ui/button';

export type CampusXRSession = { mode: CampusXRMode; session: XRSession };

export function CampusXRControls({
    renderer,
    onSession,
}: {
    renderer: WebGLRenderer;
    onSession: (session: CampusXRSession | null) => void;
}) {
    const [modes, setModes] = useState<CampusXRMode[]>([]);
    const [active, setActive] = useState(false);
    const [message, setMessage] = useState('');
    const currentSession = useRef<XRSession | null>(null);

    useEffect(() => {
        let cancelled = false;
        const platform = navigator.xr;
        if (platform) {
            void Promise.all(
                (['immersive-vr', 'immersive-ar'] as const).map(async (mode) => {
                    try {
                        return (await platform.isSessionSupported(mode)) ? mode : null;
                    } catch {
                        return null;
                    }
                }),
            ).then((supported) => {
                if (!cancelled) {
                    setModes(supported.filter((mode): mode is CampusXRMode => mode !== null));
                }
            });
        }
        return () => {
            cancelled = true;
            if (currentSession.current) {
                void currentSession.current.end().catch(() => undefined);
                currentSession.current = null;
            }
        };
    }, []);

    async function enter(mode: CampusXRMode) {
        if (!navigator.xr || currentSession.current) {
            return;
        }
        let session: XRSession | null = null;
        try {
            session = await navigator.xr.requestSession(
                mode,
                mode === 'immersive-ar' ? { requiredFeatures: ['hit-test'] } : {},
            );
            currentSession.current = session;
            session.addEventListener(
                'end',
                () => {
                    currentSession.current = null;
                    setActive(false);
                    onSession(null);
                },
                { once: true },
            );
            await renderer.xr.setSession(session);
            setActive(true);
            setMessage(
                mode === 'immersive-ar'
                    ? 'Look at a surface and select to place the model.'
                    : 'VR session active. Use your headset controls to exit.',
            );
            onSession({ mode, session });
        } catch {
            if (session) {
                void session.end().catch(() => undefined);
            }
            setMessage('The experimental immersive session could not be started.');
        }
    }

    if (modes.length === 0 && !message) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center gap-2 border-t border-[var(--cp-border)] p-4">
            {modes.map((mode) => (
                <Button
                    key={mode}
                    size="sm"
                    variant="secondary"
                    disabled={active}
                    onClick={() => void enter(mode)}
                >
                    {mode === 'immersive-vr' ? 'Experimental VR' : 'Experimental AR'}
                </Button>
            ))}
            {message ? (
                <p role="status" className="text-sm text-[var(--cp-text-muted)]">
                    {message}
                </p>
            ) : null}
        </div>
    );
}
