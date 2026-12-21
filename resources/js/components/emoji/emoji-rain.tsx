import { useMemo } from 'react';

interface EmojiRainProps {
    emojis: string[];
    count?: number;
}

/** A single shower of falling emoji across the viewport. */
export function EmojiRain({ emojis, count = 36 }: EmojiRainProps) {
    const drops = useMemo(
        () =>
            Array.from({ length: count }, (_, index) => ({
                emoji: emojis[index % emojis.length],
                left: Math.random() * 100,
                size: 22 + Math.random() * 26,
                delay: Math.random() * 1800,
                duration: 2600 + Math.random() * 1800,
                rot: (Math.random() - 0.5) * 720,
            })),
        [emojis, count],
    );

    return (
        <div
            aria-hidden="true"
            className="pointer-events-none fixed inset-0 z-[80] overflow-hidden"
        >
            {drops.map((drop, index) => (
                <span
                    key={index}
                    className="absolute top-0 animate-fall leading-none opacity-0 [animation-fill-mode:both]"
                    style={
                        {
                            left: `${drop.left}%`,
                            fontSize: drop.size,
                            animationDelay: `${drop.delay}ms`,
                            '--fall-duration': `${drop.duration}ms`,
                            '--rot': `${drop.rot}deg`,
                        } as React.CSSProperties
                    }
                >
                    {drop.emoji}
                </span>
            ))}
        </div>
    );
}
