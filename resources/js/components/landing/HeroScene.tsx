import { Float } from '@react-three/drei';
import { Canvas } from '@react-three/fiber';

function WireframeShapes() {
    return (
        <group>
            <Float speed={1.4} rotationIntensity={0.6} floatIntensity={0.9}>
                <mesh position={[-0.9, 0.3, 0]}>
                    <icosahedronGeometry args={[0.85, 1]} />
                    <meshStandardMaterial color="#3b82f6" wireframe transparent opacity={0.55} />
                </mesh>
            </Float>

            <Float speed={1.8} rotationIntensity={0.8} floatIntensity={1.1}>
                <mesh position={[0.8, -0.4, 0.2]} rotation={[0.4, 0.6, 0]}>
                    <torusKnotGeometry args={[0.55, 0.16, 96, 12]} />
                    <meshStandardMaterial color="#6366f1" wireframe transparent opacity={0.4} />
                </mesh>
            </Float>

            <Float speed={1.1} rotationIntensity={0.4} floatIntensity={0.7}>
                <mesh position={[0.1, 0.9, -0.4]}>
                    <octahedronGeometry args={[0.5, 0]} />
                    <meshStandardMaterial color="#22c55e" wireframe transparent opacity={0.45} />
                </mesh>
            </Float>
        </group>
    );
}

export default function HeroScene() {
    return (
        <Canvas
            dpr={[1, 1.25]}
            camera={{ position: [0, 0, 4.2], fov: 45 }}
            gl={{ antialias: true, alpha: true, powerPreference: 'low-power' }}
        >
            <ambientLight intensity={0.7} />
            <directionalLight position={[3, 4, 5]} intensity={1.1} />
            <directionalLight position={[-4, -2, 2]} intensity={0.35} color="#818cf8" />
            <WireframeShapes />
        </Canvas>
    );
}
