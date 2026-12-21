import { EmojiAvatar } from '@/components/emoji/emoji-avatar';
import { Emoji, EmojiIcon } from '@/components/emoji/emoji-icon';
import { toastIcon } from '@/components/emoji/toast-icon';
import { RoomChat } from '@/components/room/room-chat';
import { RoomSettingsPanel } from '@/components/room/room-settings-panel';
import { SoundToggle } from '@/components/sound-toggle';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useSocket } from '@/connection/echo';
import { useClipboard } from '@/hooks/use-clipboard';
import { useGameSounds } from '@/hooks/use-game-sounds';
import { useRoomConnectionLease } from '@/hooks/use-room-connection-lease';
import { useRoomLeave } from '@/hooks/use-room-leave';
import { useRoomUsers } from '@/hooks/use-room-users';
import { type Tone } from '@/lib/emoji';
import { cn } from '@/lib/utils';
import {
    changeOwner,
    destroyRoom,
    kickPlayer,
    leaveRoom,
    startGame,
} from '@/requests/room/room';
import { show as showProfile } from '@/routes/profile';
import { invite, rooms as roomIndex } from '@/routes/room';
import { Room, SharedData } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { ToastContainer, toast } from 'react-toastify';

const MAX_OPEN_SEATS_SHOWN = 8;
const SEAT_TILTS = ['-1.5deg', '1deg', '-0.5deg', '1.5deg'];

export default function Lobby() {
    const props = usePage<SharedData & { room: Room }>().props;
    const defaultRoom: Room = props.room as Room;
    const currentUserId = String(props.auth.user!.id);
    const [owner, setOwner] = useState<string>(defaultRoom.owner);
    const [starting, setStarting] = useState(false);
    const room = defaultRoom;
    const [settings, setSettings] = useState(room.settings);
    const { users } = useRoomUsers(room.id, room.users, currentUserId);
    const isOwner = owner === currentUserId;
    const ownerName = users.find((user) => user.id === owner)?.name;
    const canStart = users.length >= 2;
    const openSeats = Math.max(
        0,
        Math.min(settings.cap, MAX_OPEN_SEATS_SHOWN) - users.length,
    );

    useRoomLeave(room.id);
    useGameSounds(room.id, currentUserId);
    useRoomConnectionLease(
        room.id,
        props.roomConnection.heartbeatIntervalSeconds,
    );

    useSocket(`room.${room.id}`, 'ChangeOwner', (e) =>
        setOwner(e.new_owner_id),
    );
    useSocket(`room.${room.id}`, 'RoomSettingsUpdated', (e) =>
        setSettings(e.settings),
    );
    useSocket(`room.${room.id}`, 'StartGame', () => {
        router.visit(`/room/${room.id}/game`);
    });
    useSocket(`room.${room.id}`, 'RoomDestroyed', () => {
        toast.error('The owner deleted this room.');
        setTimeout(() => {
            window.location.href = roomIndex().url;
        }, 1200);
    });

    const handleStart = async () => {
        setStarting(true);
        await startGame(room.id);
        setStarting(false);
    };

    return (
        <>
            <Head title={`${room.name} lobby`} />
            <ToastContainer position="bottom-right" icon={toastIcon} />
            <div className="min-h-dvh bg-background">
                <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 px-4 py-6 sm:px-6 lg:py-10">
                    <header className="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                        <div className="min-w-0 space-y-3">
                            <p className="font-mono text-xs font-semibold tracking-[0.2em] text-muted-foreground uppercase">
                                🛋️ Lobby
                            </p>
                            <h1 className="font-display text-4xl leading-none break-all sm:text-5xl">
                                {room.name}
                            </h1>
                            <ul
                                aria-label="Room settings"
                                className="flex flex-wrap gap-2"
                            >
                                <SettingChip emoji="🔁" tone="sky">
                                    {settings.rounds}{' '}
                                    {settings.rounds === 1 ? 'round' : 'rounds'}
                                </SettingChip>
                                <SettingChip emoji="⏱️" tone="tangerine">
                                    {settings.timeLimit}s per turn
                                </SettingChip>
                                <SettingChip
                                    emoji={settings.public ? '🌍' : '🔒'}
                                    tone={settings.public ? 'clover' : 'grape'}
                                >
                                    {settings.public ? 'Public' : 'Private'}
                                </SettingChip>
                                <SettingChip emoji="👥" tone="sun">
                                    Up to {settings.cap}{' '}
                                    {settings.cap === 1 ? 'player' : 'players'}
                                </SettingChip>
                                <SettingChip emoji="🌶️" tone="cherry">
                                    <span className="capitalize">
                                        {settings.difficulty}
                                    </span>
                                </SettingChip>
                            </ul>
                        </div>
                        <div className="flex items-end gap-2">
                            <RoomCode code={room.id} />
                            <SoundToggle className="size-[2.625rem]" />
                        </div>
                    </header>

                    <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                        <div className="flex min-w-0 flex-col gap-6">
                            <section
                                aria-labelledby="players-heading"
                                className="rounded-3xl bg-card p-5 surface sm:p-6"
                            >
                                <div className="mb-5 flex items-baseline justify-between gap-3">
                                    <h2
                                        id="players-heading"
                                        className="flex items-center gap-2.5 text-xl font-bold"
                                    >
                                        <EmojiIcon emoji="👥" tone="sky" />
                                        Players
                                    </h2>
                                    <span className="font-mono text-sm font-semibold text-muted-foreground tabular-nums">
                                        {users.length}/{settings.cap}
                                    </span>
                                </div>
                                <ul className="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4">
                                    {users.map((user, index) => {
                                        const isMe = user.id === currentUserId;
                                        const isRoomOwner = user.id === owner;

                                        return (
                                            <li
                                                key={user.id}
                                                className={cn(
                                                    'relative flex animate-pop-in flex-col items-center gap-2 rounded-2xl p-4 pt-6 text-center surface-sm',
                                                    isMe
                                                        ? 'border-sky/50 bg-sky/10'
                                                        : 'bg-card',
                                                )}
                                                style={
                                                    {
                                                        '--tilt':
                                                            SEAT_TILTS[
                                                                index %
                                                                    SEAT_TILTS.length
                                                            ],
                                                    } as React.CSSProperties
                                                }
                                            >
                                                {isRoomOwner && (
                                                    <span
                                                        role="img"
                                                        aria-label="Room owner"
                                                        className="absolute -top-4 left-1/2 -translate-x-1/2 -rotate-12 text-2xl emoji-cutout"
                                                    >
                                                        👑
                                                    </span>
                                                )}
                                                <EmojiAvatar
                                                    id={user.id}
                                                    name={user.name}
                                                    src={user.avatar}
                                                    className="size-16 text-3xl"
                                                />
                                                {/* New tab: leaving the lobby page leaves the room. */}
                                                <a
                                                    href={showProfile.url(
                                                        user.id,
                                                    )}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    title={`Open ${user.name}'s profile in a new tab`}
                                                    className="block w-full truncate font-semibold underline-offset-4 hover:underline"
                                                >
                                                    {user.name}
                                                </a>
                                                {isMe && <Badge>You</Badge>}
                                                {isOwner && !isMe && (
                                                    <div className="flex gap-1">
                                                        <SeatAction
                                                            label={`Make ${user.name} the owner`}
                                                            onClick={() =>
                                                                changeOwner(
                                                                    room.id,
                                                                    user.id,
                                                                )
                                                            }
                                                        >
                                                            <Emoji>👑</Emoji>
                                                        </SeatAction>
                                                        <SeatAction
                                                            label={`Kick ${user.name}`}
                                                            onClick={() =>
                                                                kickPlayer(
                                                                    room.id,
                                                                    user.id,
                                                                )
                                                            }
                                                            className="hover:bg-destructive hover:text-destructive-foreground"
                                                        >
                                                            <Emoji>🥾</Emoji>
                                                        </SeatAction>
                                                    </div>
                                                )}
                                            </li>
                                        );
                                    })}
                                    {Array.from(
                                        { length: openSeats },
                                        (_, index) => (
                                            <li
                                                key={`open-${index}`}
                                                className="flex min-h-40 flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-muted-foreground/35 p-4 text-sm text-muted-foreground"
                                            >
                                                <span
                                                    aria-hidden="true"
                                                    className="flex size-16 items-center justify-center rounded-full border-2 border-dashed border-muted-foreground/35 text-2xl opacity-60 grayscale"
                                                >
                                                    💺
                                                </span>
                                                Open seat
                                            </li>
                                        ),
                                    )}
                                </ul>
                            </section>

                            {isOwner && (
                                <RoomSettingsPanel
                                    roomId={room.id}
                                    settings={settings}
                                    playerCount={users.length}
                                    onSaved={setSettings}
                                />
                            )}

                            <section
                                aria-label="Game controls"
                                className="flex flex-col gap-4 rounded-3xl bg-card p-5 surface sm:flex-row sm:items-center sm:justify-between sm:p-6"
                            >
                                {isOwner ? (
                                    <div className="flex flex-col gap-2">
                                        <Button
                                            size="lg"
                                            className="h-14 px-8 text-lg"
                                            disabled={!canStart || starting}
                                            onClick={handleStart}
                                        >
                                            <span aria-hidden="true">🎬</span>
                                            {starting
                                                ? 'Starting…'
                                                : 'Start game'}
                                        </Button>
                                        {!canStart && (
                                            <p className="text-sm text-muted-foreground">
                                                Need at least 2 players. Share
                                                the room code to invite someone.
                                            </p>
                                        )}
                                    </div>
                                ) : (
                                    <div className="flex items-center gap-3">
                                        <span
                                            aria-hidden="true"
                                            className="inline-block animate-bob text-4xl emoji-cutout"
                                        >
                                            🍿
                                        </span>
                                        <p className="font-semibold">
                                            Waiting for{' '}
                                            {ownerName ?? 'the owner'} to start…
                                        </p>
                                    </div>
                                )}
                                <div className="flex flex-wrap gap-2">
                                    <Button
                                        variant="outline"
                                        onClick={() => leaveRoom(room.id)}
                                    >
                                        <Emoji>🚪</Emoji>
                                        Leave room
                                    </Button>
                                    {isOwner && (
                                        <DeleteRoomDialog
                                            onConfirm={() =>
                                                destroyRoom(room.id)
                                            }
                                        />
                                    )}
                                </div>
                            </section>
                        </div>

                        <RoomChat
                            roomId={room.id}
                            defaultChat={room.chat}
                            className="h-[28rem] lg:h-auto lg:max-h-[calc(100dvh-5rem)] lg:min-h-[32rem]"
                        />
                    </div>
                </div>
            </div>
        </>
    );
}

function SettingChip({
    emoji,
    tone,
    children,
}: {
    emoji: string;
    tone: Tone;
    children: React.ReactNode;
}) {
    return (
        <li className="inline-flex items-center gap-2 rounded-full border border-border bg-card py-1 pr-3 pl-1 text-sm font-semibold">
            <EmojiIcon
                emoji={emoji}
                tone={tone}
                size="xs"
                className="rounded-full"
            />
            {children}
        </li>
    );
}

function RoomCode({ code }: { code: string }) {
    const [, copy] = useClipboard();
    const [copied, setCopied] = useState<'code' | 'invite' | null>(null);

    useEffect(() => {
        if (!copied) return;
        const timer = setTimeout(() => setCopied(null), 2000);
        return () => clearTimeout(timer);
    }, [copied]);

    const copyInviteLink = async () => {
        const link = new URL(invite.url(code), window.location.origin).href;
        setCopied((await copy(link)) ? 'invite' : null);
    };

    return (
        <div className="flex flex-col gap-1.5 md:items-end">
            <span
                id="room-code-label"
                className="font-mono text-xs font-semibold tracking-[0.2em] text-muted-foreground uppercase"
            >
                🎟️ Room code
            </span>
            <div className="flex max-w-full flex-wrap gap-2 md:justify-end">
                <button
                    type="button"
                    aria-describedby="room-code-label"
                    onClick={async () =>
                        setCopied((await copy(code)) ? 'code' : null)
                    }
                    className="inline-flex max-w-full items-center gap-3 rounded-xl bg-card px-4 py-2.5 text-left surface-sm transition-transform outline-none hover:-translate-y-px focus-visible:ring-[3px] focus-visible:ring-ring/50 active:translate-y-px"
                >
                    <span className="truncate font-mono text-sm font-semibold">
                        {code}
                    </span>
                    <span
                        className={cn(
                            'inline-flex shrink-0 items-center gap-1 text-xs font-bold',
                            copied === 'code'
                                ? 'text-success'
                                : 'text-muted-foreground',
                        )}
                        aria-live="polite"
                    >
                        {copied === 'code' ? (
                            <>
                                <Emoji>✅</Emoji> Copied
                            </>
                        ) : (
                            <>
                                <Emoji>📋</Emoji> Copy
                            </>
                        )}
                    </span>
                </button>
                <Button variant="secondary" onClick={copyInviteLink}>
                    <Emoji>{copied === 'invite' ? '✅' : '📋'}</Emoji>
                    <span aria-live="polite">
                        {copied === 'invite'
                            ? 'Invite link copied'
                            : 'Copy invite link'}
                    </span>
                </Button>
            </div>
        </div>
    );
}

function SeatAction({
    label,
    onClick,
    className,
    children,
}: {
    label: string;
    onClick: () => void;
    className?: string;
    children: React.ReactNode;
}) {
    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label={label}
                    onClick={onClick}
                    className={cn('size-8 rounded-lg', className)}
                >
                    {children}
                </Button>
            </TooltipTrigger>
            <TooltipContent>{label}</TooltipContent>
        </Tooltip>
    );
}

function DeleteRoomDialog({ onConfirm }: { onConfirm: () => void }) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button variant="destructive">
                    <Emoji>🗑️</Emoji>
                    Delete room
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <EmojiIcon emoji="🗑️" tone="cherry" size="lg" />
                <DialogTitle>Delete this room?</DialogTitle>
                <DialogDescription>
                    Everyone in the lobby will be sent back to the rooms list,
                    and the chat will be gone.
                </DialogDescription>
                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button variant="outline">Keep room</Button>
                    </DialogClose>
                    <Button variant="destructive" onClick={onConfirm}>
                        Delete room
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
