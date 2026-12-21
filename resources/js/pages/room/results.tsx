import { EmojiAvatar } from '@/components/emoji/emoji-avatar';
import { Emoji, EmojiIcon } from '@/components/emoji/emoji-icon';
import { EmojiRain } from '@/components/emoji/emoji-rain';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { avatarFor, PODIUM_MEDALS } from '@/lib/emoji';
import { cn } from '@/lib/utils';
import { leaveRoom } from '@/requests/room/room';
import { show as showProfile } from '@/routes/profile';
import { Room, SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';

interface ResultsRoom {
    id: string;
    name: string;
    owner: string;
    users: Room['users'];
}

interface PodiumSlot {
    rank: number;
    pedestal: string;
    color: string;
    /** Lower places rise first so the winner lands last. */
    delay: number;
}

// Rendered left to right: second, first, third.
const PODIUM: PodiumSlot[] = [
    { rank: 1, pedestal: 'h-28 sm:h-32', color: 'bg-sky', delay: 200 },
    { rank: 0, pedestal: 'h-40 sm:h-48', color: 'bg-sun', delay: 450 },
    { rank: 2, pedestal: 'h-20 sm:h-24', color: 'bg-tangerine', delay: 0 },
];

const RAIN_MS = 5500;

const ordinal = (position: number): string => {
    const tens = position % 100;
    if (tens >= 11 && tens <= 13) return `${position}th`;
    switch (position % 10) {
        case 1:
            return `${position}st`;
        case 2:
            return `${position}nd`;
        case 3:
            return `${position}rd`;
        default:
            return `${position}th`;
    }
};

export default function Results() {
    const props = usePage<SharedData & { room: ResultsRoom }>().props;
    const room = props.room as ResultsRoom;
    const currentUserId = props.auth.user ? String(props.auth.user.id) : null;

    const sorted = useMemo(
        () => [...room.users].sort((a, b) => b.score - a.score),
        [room.users],
    );
    const winner = sorted[0];
    const myIndex = sorted.findIndex((user) => user.id === currentUserId);
    const iWon = myIndex === 0;

    const [raining, setRaining] = useState(true);
    useEffect(() => {
        const timer = setTimeout(() => setRaining(false), RAIN_MS);
        return () => clearTimeout(timer);
    }, []);
    const rainEmojis = useMemo(
        () => [
            '🎉',
            '⭐',
            '🏆',
            '🥳',
            winner ? avatarFor(winner.id).emoji : '✨',
        ],
        [winner],
    );

    return (
        <>
            <Head title={`${room.name} results`} />
            {raining && winner && <EmojiRain emojis={rainEmojis} />}
            <main className="min-h-dvh bg-background">
                <div className="mx-auto flex w-full max-w-4xl flex-col gap-10 px-4 py-10 sm:px-6 sm:py-14">
                    <header className="space-y-3 text-center">
                        <p className="font-mono text-xs font-semibold tracking-[0.2em] text-muted-foreground uppercase">
                            🏁 Final scores · {room.name}
                        </p>
                        <h1 className="font-display text-5xl leading-none sm:text-6xl">
                            {!winner
                                ? 'Game over'
                                : iWon
                                  ? 'You win!'
                                  : `${winner.name} wins!`}
                        </h1>
                        {myIndex > 0 && (
                            <p className="text-lg font-semibold text-muted-foreground">
                                You finished {ordinal(myIndex + 1)} of{' '}
                                {sorted.length}.
                            </p>
                        )}
                    </header>

                    {sorted.length > 0 && (
                        <ol
                            aria-label="Podium"
                            className="mx-auto flex w-full max-w-xl items-end justify-center gap-3 sm:gap-5"
                        >
                            {PODIUM.map((slot) => {
                                const user = sorted[slot.rank];
                                if (!user) return null;
                                const isMe = user.id === currentUserId;
                                const isFirst = slot.rank === 0;

                                return (
                                    <li
                                        key={user.id}
                                        className="flex w-1/3 max-w-44 min-w-0 flex-col items-center"
                                    >
                                        <div
                                            className="relative flex w-full animate-pop-in flex-col items-center gap-2 pb-3 text-center"
                                            style={{
                                                animationDelay: `${slot.delay + 500}ms`,
                                            }}
                                        >
                                            {isFirst && (
                                                <span className="absolute -top-5 z-10 rotate-[-8deg] rounded-full bg-sun px-3 py-0.5 text-xs font-bold text-ink surface-sm">
                                                    Winner
                                                </span>
                                            )}
                                            <div className="relative">
                                                <EmojiAvatar
                                                    id={user.id}
                                                    name={user.name}
                                                    src={user.avatar}
                                                    className={cn(
                                                        isFirst
                                                            ? 'size-20 text-4xl'
                                                            : 'size-16 text-3xl',
                                                    )}
                                                />
                                                <span
                                                    role="img"
                                                    aria-label={`${ordinal(slot.rank + 1)} place`}
                                                    className="absolute -right-2 -bottom-1 text-2xl emoji-cutout"
                                                >
                                                    {PODIUM_MEDALS[slot.rank]}
                                                </span>
                                            </div>
                                            <Link
                                                href={showProfile(user.id)}
                                                className="block w-full truncate font-semibold underline-offset-4 hover:underline"
                                            >
                                                {user.name}
                                                {isMe && (
                                                    <span className="sr-only">
                                                        {' '}
                                                        (you)
                                                    </span>
                                                )}
                                            </Link>
                                            <div className="font-mono text-sm font-bold tabular-nums">
                                                {user.score} pts
                                            </div>
                                        </div>
                                        <div
                                            aria-hidden="true"
                                            className={cn(
                                                'flex w-full origin-bottom keycap animate-rise items-start justify-center rounded-t-2xl pt-3 font-display text-4xl text-ink',
                                                slot.pedestal,
                                                slot.color,
                                                isMe &&
                                                    'outline-4 outline-offset-2 outline-foreground',
                                            )}
                                            style={{
                                                animationDelay: `${slot.delay}ms`,
                                            }}
                                        >
                                            {slot.rank + 1}
                                        </div>
                                    </li>
                                );
                            })}
                        </ol>
                    )}

                    <section
                        aria-labelledby="standings-heading"
                        className="overflow-hidden rounded-3xl bg-card surface"
                    >
                        <h2
                            id="standings-heading"
                            className="flex items-center gap-2.5 border-b border-border px-5 py-4 text-lg font-bold sm:px-6"
                        >
                            <EmojiIcon emoji="📊" tone="grape" />
                            Full standings
                        </h2>
                        {sorted.length > 0 ? (
                            <ol className="divide-y divide-border">
                                {sorted.map((user, index) => {
                                    const isMe = user.id === currentUserId;

                                    return (
                                        <li
                                            key={user.id}
                                            className={cn(
                                                'flex items-center gap-3 px-5 py-3 sm:px-6',
                                                isMe && 'bg-accent',
                                            )}
                                        >
                                            <span className="w-9 shrink-0 text-center font-mono text-sm font-bold text-muted-foreground tabular-nums">
                                                {index <
                                                PODIUM_MEDALS.length ? (
                                                    <span
                                                        role="img"
                                                        aria-label={`${ordinal(index + 1)} place`}
                                                        className="text-xl"
                                                    >
                                                        {PODIUM_MEDALS[index]}
                                                    </span>
                                                ) : (
                                                    `#${index + 1}`
                                                )}
                                            </span>
                                            <EmojiAvatar
                                                id={user.id}
                                                src={user.avatar}
                                                className="size-10"
                                            />
                                            <div className="min-w-0 flex-1">
                                                <div className="flex items-center gap-2">
                                                    <Link
                                                        href={showProfile(
                                                            user.id,
                                                        )}
                                                        className="truncate font-semibold underline-offset-4 hover:underline"
                                                    >
                                                        {user.name}
                                                    </Link>
                                                    {isMe && <Badge>You</Badge>}
                                                </div>
                                                {/* GameService::finish() currently zeroes this before results load. */}
                                                {(user.correct_guesses ?? 0) >
                                                    0 && (
                                                    <div className="text-sm text-muted-foreground">
                                                        {user.correct_guesses}{' '}
                                                        correct{' '}
                                                        {user.correct_guesses ===
                                                        1
                                                            ? 'guess'
                                                            : 'guesses'}
                                                    </div>
                                                )}
                                            </div>
                                            <span className="font-mono text-base font-bold tabular-nums">
                                                {user.score}
                                                <span className="ml-1 text-xs text-muted-foreground">
                                                    pts
                                                </span>
                                            </span>
                                        </li>
                                    );
                                })}
                            </ol>
                        ) : (
                            <p className="px-6 py-8 text-center text-muted-foreground">
                                Nobody stayed until the end of this game.
                            </p>
                        )}
                    </section>

                    <div className="flex flex-col justify-center gap-3 sm:flex-row">
                        <Button
                            size="lg"
                            onClick={() => router.visit(`/room/${room.id}`)}
                        >
                            <Emoji>🛋️</Emoji>
                            Back to lobby
                        </Button>
                        <Button
                            size="lg"
                            variant="outline"
                            onClick={() => leaveRoom(room.id)}
                        >
                            <Emoji>🚪</Emoji>
                            Leave room
                        </Button>
                    </div>
                </div>
            </main>
        </>
    );
}
