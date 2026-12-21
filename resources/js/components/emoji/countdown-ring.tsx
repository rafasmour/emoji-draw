import { cn } from '@/lib/utils';
import { useEffect, useState } from 'react';

interface CountdownRingProps {
    /** Epoch milliseconds when the round ends; the ring ticks on its own. */
    endsAt?: number;
    /** Seconds left, for a ring whose time is driven by the parent instead. */
    seconds?: number;
    /** Full round length in seconds, used to size the ring. */
    duration: number;
    size?: number;
    className?: string;
}

const URGENT_SECONDS = 10;

// Before a turn starts (get-ready intro) endsAt is more than `duration` away;
// hold the ring full until the turn actually starts.
const secondsUntil = (endsAt: number, duration: number) =>
    Math.min(duration, Math.max(0, Math.ceil((endsAt - Date.now()) / 1000)));

export function CountdownRing({
    endsAt,
    seconds,
    duration,
    size = 56,
    className,
}: CountdownRingProps) {
    const [ticking, setTicking] = useState(() =>
        endsAt === undefined ? 0 : secondsUntil(endsAt, duration),
    );
    const secondsLeft = seconds ?? ticking;

    useEffect(() => {
        if (endsAt === undefined) return;
        setTicking(secondsUntil(endsAt, duration));
        const timer = setInterval(
            () => setTicking(secondsUntil(endsAt, duration)),
            250,
        );
        return () => clearInterval(timer);
    }, [endsAt, duration]);

    const radius = 17.5;
    const circumference = 2 * Math.PI * radius;
    const progress = duration > 0 ? Math.min(secondsLeft / duration, 1) : 0;
    const urgent = secondsLeft > 0 && secondsLeft <= URGENT_SECONDS;

    return (
        <div
            role="timer"
            aria-label={`${secondsLeft} seconds left`}
            className={cn(
                'relative inline-flex shrink-0 items-center justify-center',
                urgent && 'animate-heartbeat',
                className,
            )}
            style={{ width: size, height: size }}
        >
            <svg
                viewBox="0 0 48 48"
                className="absolute inset-0 -rotate-90"
                aria-hidden="true"
            >
                <circle
                    cx="24"
                    cy="24"
                    r={22}
                    className="fill-card stroke-border"
                    strokeWidth="2"
                />
                <circle
                    cx="24"
                    cy="24"
                    r={radius}
                    className="fill-none stroke-muted"
                    strokeWidth="5"
                />
                <circle
                    cx="24"
                    cy="24"
                    r={radius}
                    fill="none"
                    strokeWidth="5"
                    strokeLinecap="round"
                    className={cn(
                        'transition-[stroke-dashoffset,stroke] duration-300 ease-linear',
                        urgent
                            ? 'stroke-cherry'
                            : 'stroke-[var(--round,var(--sun))]',
                    )}
                    strokeDasharray={circumference}
                    strokeDashoffset={circumference * (1 - progress)}
                />
            </svg>
            <span
                className={cn(
                    'relative font-mono text-sm font-bold tabular-nums',
                    urgent && 'text-cherry',
                )}
            >
                {secondsLeft}
            </span>
        </div>
    );
}
