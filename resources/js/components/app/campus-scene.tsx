import { useEffect, useMemo, useRef, Suspense } from 'react';
import type { ReactNode } from 'react';
import { Canvas, useFrame, useLoader, useThree } from '@react-three/fiber';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { Matrix4, Vector3 } from 'three';
import type { Group, Mesh, WebGLRenderer } from 'three';

export type CampusXRMode = 'immersive-vr' | 'immersive-ar';

type HitSource = { cancel: () => void };
type HitSession = XRSession & {
    requestHitTestSource?: (options: { space: XRReferenceSpace }) => Promise<HitSource>;
};
type HitFrame = XRFrame & {
    getHitTestResults?: (
        source: HitSource,
    ) => { getPose: (space: XRReferenceSpace) => XRPose | undefined }[];
};

function XRPlacement({ session, children }: { session: XRSession; children: ReactNode }) {
    const group = useRef<Group>(null);
    const reticle = useRef<Group>(null);
    const source = useRef<HitSource | null>(null);
    const latestPose = useRef<Matrix4 | null>(null);
    const placed = useRef(false);
    const { invalidate } = useThree();

    useEffect(() => {
        let cancelled = false;
        const hitSession = session as HitSession;
        void session
            .requestReferenceSpace('viewer')
            .then(async (space) => {
                const hitSource = await hitSession.requestHitTestSource?.({ space });
                if (cancelled) {
                    hitSource?.cancel();
                } else {
                    source.current = hitSource ?? null;
                }
            })
            .catch(() => undefined);
        const place = () => {
            if (latestPose.current && group.current) {
                group.current.matrix.copy(latestPose.current);
                group.current.matrix.scale(new Vector3(0.15, 0.15, 0.15));
                group.current.matrixWorldNeedsUpdate = true;
                group.current.visible = true;
                placed.current = true;
                if (reticle.current) {
                    reticle.current.visible = false;
                }
            }
        };
        session.addEventListener('select', place);
        return () => {
            cancelled = true;
            session.removeEventListener('select', place);
            source.current?.cancel();
            source.current = null;
            invalidate();
        };
    }, [session, invalidate]);

    useFrame(({ gl }, _, frame) => {
        const referenceSpace = gl.xr.getReferenceSpace();
        if (!frame || !referenceSpace || !source.current || placed.current) {
            return;
        }
        const hit = (frame as HitFrame).getHitTestResults?.(source.current)[0];
        const pose = hit?.getPose(referenceSpace);
        if (reticle.current) {
            reticle.current.visible = Boolean(pose);
            if (pose) {
                reticle.current.matrix.fromArray(pose.transform.matrix);
                reticle.current.matrixWorldNeedsUpdate = true;
                latestPose.current ??= new Matrix4();
                latestPose.current.fromArray(pose.transform.matrix);
            } else {
                latestPose.current = null;
            }
        }
    });

    return (
        <>
            <group ref={reticle} matrixAutoUpdate={false} visible={false}>
                <mesh rotation={[-Math.PI / 2, 0, 0]}>
                    <ringGeometry args={[0.06, 0.08, 32]} />
                    <meshBasicMaterial color="#60a5fa" side={2} />
                </mesh>
            </group>
            <group ref={group} matrixAutoUpdate={false} visible={false}>
                <group position={[0, 1.04, 0]}>{children}</group>
            </group>
        </>
    );
}

function CampusModel({ onReady }: { onReady: () => void }) {
    const model = useLoader(GLTFLoader, '/campus.gltf');
    const scene = useMemo(() => {
        const copy = model.scene.clone(true);
        copy.traverse((object) => {
            if ('isMesh' in object && object.isMesh) {
                object.castShadow = true;
                object.receiveShadow = true;
            }
        });
        return copy;
    }, [model]);

    useEffect(onReady, [onReady]);

    return <primitive object={scene} />;
}

function SceneControls({ onUnavailable }: { onUnavailable: () => void }) {
    const { camera, gl, invalidate, frameloop } = useThree();

    useEffect(() => {
        if (frameloop === 'demand') {
            invalidate();
        }
    }, [frameloop, invalidate]);

    useEffect(() => {
        const controls = new OrbitControls(camera, gl.domElement);
        controls.target.set(0, -0.1, 0);
        controls.minDistance = 3;
        controls.maxDistance = 9;
        controls.maxPolarAngle = Math.PI / 2.1;
        const handleChange = () => invalidate();
        controls.addEventListener('change', handleChange);
        const handleContextLost = (event: Event) => {
            event.preventDefault();
            onUnavailable();
        };
        gl.domElement.addEventListener('webglcontextlost', handleContextLost);
        invalidate();
        return () => {
            gl.domElement.removeEventListener('webglcontextlost', handleContextLost);
            controls.removeEventListener('change', handleChange);
            controls.dispose();
        };
    }, [camera, gl, invalidate, onUnavailable]);

    return null;
}

function GridFloor() {
    return (
        <mesh rotation={[-Math.PI / 2, 0, 0]} position={[0, -1.04, 0]}>
            <planeGeometry args={[14, 14]} />
            <shaderMaterial
                transparent
                depthWrite={false}
                vertexShader={`
                    varying vec2 vUv;
                    void main() {
                        vUv = uv;
                        gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
                    }
                `}
                fragmentShader={`
                    varying vec2 vUv;
                    void main() {
                        vec2 cell = abs(fract(vUv * 28.0 - 0.5) - 0.5);
                        float line = smoothstep(0.46, 0.49, max(cell.x, cell.y));
                        float fade = 1.0 - smoothstep(0.08, 0.38, distance(vUv, vec2(0.5)));
                        gl_FragColor = vec4(0.25, 0.65, 0.9, line * fade * 0.5);
                    }
                `}
            />
        </mesh>
    );
}

function GravityBall() {
    const ball = useRef<Mesh>(null);
    const velocity = useRef(0);
    const resting = useRef(false);
    const { invalidate } = useThree();

    useEffect(() => invalidate(), [invalidate]);
    useFrame((_, delta) => {
        if (!ball.current || resting.current) {
            return;
        }
        const step = Math.min(delta, 1 / 30);
        velocity.current -= 9.8 * step;
        ball.current.position.y += velocity.current * step;
        if (ball.current.position.y <= -0.86) {
            ball.current.position.y = -0.86;
            velocity.current = Math.abs(velocity.current) * 0.65;
            if (velocity.current < 0.15) {
                resting.current = true;
                return;
            }
        }
        invalidate();
    });

    return (
        <mesh ref={ball} position={[2.1, 1.4, 0.5]} castShadow>
            <sphereGeometry args={[0.16, 16, 12]} />
            <meshStandardMaterial color="#fbbf24" />
        </mesh>
    );
}

export default function CampusScene({
    showGravity,
    onReady,
    onUnavailable,
    onRenderer,
    xrSession,
    active,
}: {
    showGravity: boolean;
    onReady: () => void;
    onUnavailable: () => void;
    onRenderer: (renderer: WebGLRenderer) => void;
    xrSession: { mode: CampusXRMode; session: XRSession } | null;
    active: boolean;
}) {
    const content = (
        <>
            <Suspense fallback={null}>
                <CampusModel onReady={onReady} />
            </Suspense>
            <GridFloor />
            <mesh rotation={[-Math.PI / 2, 0, 0]} position={[0, -1.035, 0]} receiveShadow>
                <planeGeometry args={[12, 12]} />
                <shadowMaterial transparent opacity={0.3} />
            </mesh>
            {showGravity && !xrSession ? <GravityBall /> : null}
        </>
    );

    return (
        <Canvas
            shadows
            frameloop={active ? 'demand' : 'never'}
            dpr={[1, 1.25]}
            camera={{ position: [4, 2.6, 4.7], fov: 38 }}
            gl={{ alpha: true, antialias: true, powerPreference: 'low-power' }}
            onCreated={({ gl }) => {
                gl.xr.enabled = true;
                gl.xr.setReferenceSpaceType('local');
                onRenderer(gl);
            }}
        >
            <ambientLight intensity={1.4} />
            <directionalLight
                position={[4, 7, 4]}
                intensity={2}
                castShadow
                shadow-mapSize={[256, 256]}
            />
            <directionalLight position={[-4, 2, -3]} intensity={0.8} color="#60a5fa" />
            {xrSession?.mode === 'immersive-ar' ? (
                <XRPlacement session={xrSession.session}>{content}</XRPlacement>
            ) : xrSession?.mode === 'immersive-vr' ? (
                <group position={[0, 1.2, -3]} scale={0.7}>
                    {content}
                </group>
            ) : (
                content
            )}
            <SceneControls onUnavailable={onUnavailable} />
        </Canvas>
    );
}
