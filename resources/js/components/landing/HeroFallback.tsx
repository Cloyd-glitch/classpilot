export default function HeroFallback() {
    return (
        <div aria-hidden="true" className="relative h-full w-full max-w-lg">
            <svg
                viewBox="0 0 400 400"
                className="h-full w-full"
                role="img"
                aria-label="Illustration of a school dashboard"
            >
                <defs>
                    <linearGradient id="cp-hero-card" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stopColor="var(--cp-surface)" />
                        <stop offset="100%" stopColor="var(--cp-surface-muted)" />
                    </linearGradient>
                </defs>

                {/* Back card */}
                <g transform="translate(70 60) rotate(-6 130 130)">
                    <rect
                        x="0"
                        y="0"
                        width="260"
                        height="260"
                        rx="16"
                        fill="url(#cp-hero-card)"
                        stroke="var(--cp-border)"
                    />
                    <rect
                        x="24"
                        y="28"
                        width="90"
                        height="14"
                        rx="7"
                        fill="var(--cp-primary)"
                        opacity="0.85"
                    />
                    <rect
                        x="24"
                        y="56"
                        width="150"
                        height="10"
                        rx="5"
                        fill="var(--cp-border-strong)"
                        opacity="0.6"
                    />
                    <rect x="24" y="80" width="120" height="10" rx="5" fill="var(--cp-border)" />
                    {/* mini bars */}
                    {[0, 1, 2, 3, 4].map((i) => (
                        <rect
                            key={i}
                            x={24 + i * 30}
                            y={140 - i * 14}
                            width="18"
                            height={40 + i * 14}
                            rx="4"
                            fill="var(--cp-primary)"
                            opacity={0.35 + i * 0.13}
                        />
                    ))}
                </g>

                {/* Front card */}
                <g transform="translate(120 150) rotate(4 120 120)">
                    <rect
                        x="0"
                        y="0"
                        width="240"
                        height="180"
                        rx="16"
                        fill="var(--cp-surface)"
                        stroke="var(--cp-border)"
                    />
                    <circle cx="34" cy="34" r="14" fill="var(--cp-success-soft)" />
                    <path
                        d="M27 34 l5 5 l10 -11"
                        stroke="var(--cp-success)"
                        strokeWidth="3"
                        fill="none"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                    />
                    <rect
                        x="60"
                        y="26"
                        width="110"
                        height="12"
                        rx="6"
                        fill="var(--cp-text)"
                        opacity="0.8"
                    />
                    <rect
                        x="60"
                        y="46"
                        width="70"
                        height="9"
                        rx="4.5"
                        fill="var(--cp-border-strong)"
                        opacity="0.6"
                    />
                    {/* roster rows */}
                    {[0, 1, 2].map((i) => (
                        <g key={i} transform={`translate(20 ${86 + i * 30})`}>
                            <circle cx="12" cy="8" r="8" fill="var(--cp-primary-soft)" />
                            <rect
                                x="28"
                                y="2"
                                width="140"
                                height="8"
                                rx="4"
                                fill="var(--cp-border-strong)"
                                opacity="0.5"
                            />
                            <rect
                                x="180"
                                y="2"
                                width="36"
                                height="12"
                                rx="6"
                                fill="var(--cp-success-soft)"
                            />
                        </g>
                    ))}
                </g>

                {/* Floating chip */}
                <g transform="translate(300 90)">
                    <rect x="0" y="0" width="86" height="34" rx="17" fill="var(--cp-primary)" />
                    <text
                        x="43"
                        y="22"
                        textAnchor="middle"
                        fontSize="13"
                        fontWeight="600"
                        fill="#ffffff"
                        fontFamily="inherit"
                    >
                        AI review
                    </text>
                </g>
                <g transform="translate(20 320)">
                    <rect
                        x="0"
                        y="0"
                        width="96"
                        height="34"
                        rx="17"
                        fill="var(--cp-surface)"
                        stroke="var(--cp-border)"
                    />
                    <text
                        x="48"
                        y="22"
                        textAnchor="middle"
                        fontSize="13"
                        fontWeight="600"
                        fill="var(--cp-text)"
                        fontFamily="inherit"
                    >
                        Parent portal
                    </text>
                </g>
            </svg>
        </div>
    );
}
