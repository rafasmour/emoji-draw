import { CELEBRATION_EMOJIS } from '@/lib/emoji';
import { useCallback, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';

export interface BurstOptions {
    x: number;
    y: number;
    emojis?: string[];
    count?: number;
    spread?: number;
}

interface Burst extends Required<BurstOptions> {
    id: number;
}

const BURST_LIFETIME_MS = 1600;

/** Fires one-off emoji explosions at viewport coordinates. */
export function useEmojiBursts() {
    const [bursts, setBursts] = useState<Burst[]>([]);
    const nextId = useRef(0);

    const fire = useCallback(
        ({
            x,
            y,
            emojis = CELEBRATION_EMOJIS,
            count = 18,
            spread = 160,
        }: BurstOptions) => {
            const id = ++nextId.current;
            setBursts((prev) => [...prev, { id, x, y, emojis, count, spread }]);
            setTimeout(() => {
                setBursts((prev) => prev.filter((burst) => burst.id !== id));
            }, BURST_LIFETIME_MS);
        },
        [],
    );

    const fireAt = useCallback(
        (
            element: Element | null,
            options: Omit<BurstOptions, 'x' | 'y'> = {},
        ) => {
            if (!element) return;
            const rect = element.getBoundingClientRect();
            fire({
                ...options,
                x: rect.left + rect.width / 2,
                y: rect.top + rect.height / 2,
            });
        },
        [fire],
    );

    return { bursts, fire, fireAt };
}

export function EmojiBurstLayer({ bursts }: { bursts: Burst[] }) {
    if (typeof document === 'undefined' || bursts.length === 0) return null;

    return createPortal(
        <div
            aria-hidden="true"
            className="pointer-events-none fixed inset-0 z-[90] overflow-hidden"
        >
            {bursts.map((burst) => (
                <BurstParticles key={burst.id} burst={burst} />
            ))}
        </div>,
        document.body,
    );
}

function BurstParticles({ burst }: { burst: Burst }) {
    const particles = useMemo(
        () =>
            Array.from({ length: burst.count }, (_, index) => {
                const angle =
                    (index / burst.count) * Math.PI * 2 + Math.random() * 0.6;
                const distance = burst.spread * (0.55 + Math.random() * 0.6);
                return {
                    emoji: burst.emojis[index % burst.emojis.length],
                    dx: Math.cos(angle) * distance,
                    // bias upwards so it reads as a pop, not a ring
                    dy: Math.sin(angle) * distance - burst.spread * 0.35,
                    rot: (Math.random() - 0.5) * 540,
                    scale: 0.8 + Math.random() * 0.7,
                    size: 20 + Math.random() * 18,
                    delay: Math.random() * 90,
                    duration: 900 + Math.random() * 500,
                };
            }),
        [burst],
    );

    return (
        <>
            {particles.map((particle, index) => (
                <span
                    key={index}
                    className="absolute animate-burst leading-none"
                    style={
                        {
                            left: burst.x,
                            top: burst.y,
                            fontSize: particle.size,
                            animationDelay: `${particle.delay}ms`,
                            '--dx': `${particle.dx}px`,
                            '--dy': `${particle.dy}px`,
                            '--rot': `${particle.rot}deg`,
                            '--scale': particle.scale,
                            '--burst-duration': `${particle.duration}ms`,
                        } as React.CSSProperties
                    }
                >
                    {particle.emoji}
                </span>
            ))}
        </>
    );
}
