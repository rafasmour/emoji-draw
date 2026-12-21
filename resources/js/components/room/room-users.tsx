import { EmojiAvatar } from '@/components/emoji/emoji-avatar';
import { Emoji, EmojiIcon } from '@/components/emoji/emoji-icon';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';
import { changeOwner, kickPlayer } from '@/requests/room/room';
import { Room } from '@/types';

export interface RoomUsersProps {
    roomId: string;
    users: Room['users'];
    flashes: Record<string, number>;
    owner: string;
    artist?: string;
    currentUserId: string;
    /** Horizontal strip of chips for small screens. */
    compact?: boolean;
    className?: string;
}

export function RoomUsers({
    roomId,
    users,
    flashes,
    owner,
    artist,
    currentUserId,
    compact = false,
    className,
}: RoomUsersProps) {
    const isOwner = owner === currentUserId;
    const ranked = [...users].sort((a, b) => (b.score ?? 0) - (a.score ?? 0));

    if (compact) {
        return (
            <section
                aria-label="Players"
                className={cn(
                    '-mx-3 -mt-4 overflow-x-auto px-3 pt-5 pb-1',
                    className,
                )}
            >
                <ol className="flex gap-2">
                    {ranked.map((user) => (
                        <li
                            key={user.id}
                            className={cn(
                                'relative flex shrink-0 items-center gap-2 rounded-full border bg-card py-1 pr-3 pl-1',
                                user.guessed
                                    ? 'border-success bg-success/15'
                                    : 'border-border',
                                artist === user.id && 'bg-accent',
                            )}
                        >
                            <EmojiAvatar
                                id={user.id}
                                name={user.name}
                                src={user.avatar}
                                className="size-8 border text-base"
                            />
                            <span className="max-w-24 truncate text-sm font-semibold">
                                {user.id === currentUserId ? 'You' : user.name}
                            </span>
                            <span className="font-mono text-xs font-bold tabular-nums">
                                {user.score ?? 0}
                            </span>
                            {artist === user.id && (
                                <span aria-label="drawing">🎨</span>
                            )}
                            {user.guessed && (
                                <span aria-label="guessed it">✅</span>
                            )}
                            <ScoreFlash points={flashes[user.id]} />
                        </li>
                    ))}
                </ol>
            </section>
        );
    }

    return (
        <section
            aria-label="Players"
            className={cn(
                'flex min-h-0 flex-col overflow-hidden rounded-2xl bg-card surface',
                className,
            )}
        >
            <header className="flex items-center justify-between gap-2 border-b border-border px-4 py-3">
                <h2 className="flex items-center gap-2 font-bold">
                    <EmojiIcon emoji="👥" tone="sky" size="xs" />
                    Players
                </h2>
                <span className="font-mono text-[0.65rem] font-semibold tracking-[0.2em] text-muted-foreground uppercase">
                    {users.length} in room
                </span>
            </header>
            <ol className="min-h-0 flex-1 divide-y divide-border overflow-y-auto">
                {ranked.map((user, index) => {
                    const isArtist = artist === user.id;

                    return (
                        <li
                            key={user.id}
                            className={cn(
                                'group relative flex items-center gap-3 px-4 py-2.5 transition-colors',
                                user.guessed && 'bg-success/12',
                                isArtist && 'bg-accent',
                            )}
                        >
                            <span className="w-5 text-center font-mono text-xs font-bold text-muted-foreground">
                                {index + 1}
                            </span>
                            <div className="relative">
                                <EmojiAvatar
                                    id={user.id}
                                    name={user.name}
                                    src={user.avatar}
                                />
                                {(isArtist || user.guessed) && (
                                    <span
                                        aria-hidden="true"
                                        className="absolute -right-1.5 -bottom-1 animate-pop-in text-base leading-none emoji-cutout"
                                    >
                                        {isArtist ? '🎨' : '✅'}
                                    </span>
                                )}
                            </div>
                            <div className="min-w-0 flex-1">
                                <div className="flex items-center gap-1.5">
                                    <span className="truncate text-sm font-bold">
                                        {user.name}
                                    </span>
                                    {owner === user.id && (
                                        <span
                                            role="img"
                                            aria-label="room owner"
                                            title="Room owner"
                                        >
                                            👑
                                        </span>
                                    )}
                                    {currentUserId === user.id && (
                                        <span className="rounded-full bg-sky px-1.5 text-[0.65rem] font-bold text-ink">
                                            YOU
                                        </span>
                                    )}
                                </div>
                                <div className="text-xs font-medium text-muted-foreground">
                                    {isArtist
                                        ? 'Drawing'
                                        : user.guessed
                                          ? 'Guessed it!'
                                          : `${user.correct_guesses ?? 0} correct`}
                                </div>
                            </div>
                            <div className="relative font-mono text-sm font-bold tabular-nums">
                                {user.score ?? 0}
                                <ScoreFlash points={flashes[user.id]} />
                            </div>
                            {isOwner && user.id !== currentUserId && (
                                <div className="flex gap-1 opacity-100 transition-opacity sm:opacity-0 sm:group-focus-within:opacity-100 sm:group-hover:opacity-100">
                                    <Tooltip>
                                        <TooltipTrigger asChild>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="size-8"
                                                aria-label={`Make ${user.name} the room owner`}
                                                onClick={() =>
                                                    changeOwner(roomId, user.id)
                                                }
                                            >
                                                <Emoji>👑</Emoji>
                                            </Button>
                                        </TooltipTrigger>
                                        <TooltipContent>
                                            Make room owner
                                        </TooltipContent>
                                    </Tooltip>
                                    <Tooltip>
                                        <TooltipTrigger asChild>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="size-8 hover:text-cherry"
                                                aria-label={`Kick ${user.name}`}
                                                onClick={() =>
                                                    kickPlayer(roomId, user.id)
                                                }
                                            >
                                                <Emoji>🥾</Emoji>
                                            </Button>
                                        </TooltipTrigger>
                                        <TooltipContent>
                                            Kick player
                                        </TooltipContent>
                                    </Tooltip>
                                </div>
                            )}
                        </li>
                    );
                })}
            </ol>
        </section>
    );
}

function ScoreFlash({ points }: { points?: number }) {
    if (points === undefined) return null;

    return (
        <span
            key={points}
            aria-hidden="true"
            className="pointer-events-none absolute right-0 bottom-full mb-1 animate-float-up rounded-full bg-success px-1.5 font-mono text-xs font-bold text-success-foreground surface-sm"
        >
            +{points}
        </span>
    );
}
