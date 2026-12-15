import { EmojiAvatar } from '@/components/emoji/emoji-avatar';
import { Emoji, EmojiIcon } from '@/components/emoji/emoji-icon';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { TONE_WASH, toneFor } from '@/lib/emoji';
import { cn, generateRoomName } from '@/lib/utils';
import { joinRoom } from '@/requests/room/room';
import { rooms as roomsIndex } from '@/routes/room';
import {
    type BreadcrumbItem,
    type PaginatedResponse,
    type RoomIndexRow,
    type SharedData,
} from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import * as React from 'react';
import { toast } from 'react-toastify';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Rooms',
        href: roomsIndex().url,
    },
];

type RoomIndexPageProps = SharedData & {
    rooms: PaginatedResponse<RoomIndexRow>;
};

const MAX_AVATARS = 4;

/** "3/8" → { count: 3, cap: 8 } */
const parsePlayers = (players: string) => {
    const [count, cap] = players.split('/').map((part) => parseInt(part, 10));
    return { count: count || 0, cap: cap || 0 };
};

export default function RoomIndex() {
    const { rooms, flash } = usePage<RoomIndexPageProps>().props;
    const [creating, setCreating] = React.useState(false);

    // E.g. an invite link to a room that is full, gone, or that kicked you.
    React.useEffect(() => {
        if (flash.error) toast.error(flash.error);
    }, [flash.error]);

    const createRoom = React.useCallback(() => {
        router.post(
            '/room/create',
            { name: generateRoomName() },
            {
                onStart: () => setCreating(true),
                onFinish: () => setCreating(false),
            },
        );
    }, []);

    const goToPage = React.useCallback(
        (page: number) => {
            if (page < 1 || page > rooms.last_page) return;

            router.visit(roomsIndex.url({ query: { page } }), {
                only: ['rooms'],
                preserveScroll: true,
                preserveState: true,
            });
        },
        [rooms.last_page],
    );

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Rooms" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
                <section className="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="space-y-2">
                        <h1 className="font-display text-4xl leading-none sm:text-5xl">
                            Pick a room
                        </h1>
                        <p className="max-w-xl text-muted-foreground">
                            Jump into a public game, or start your own and send
                            friends the room code.
                        </p>
                    </div>
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <JoinByCode />
                        <Button
                            size="lg"
                            onClick={createRoom}
                            disabled={creating}
                        >
                            <Emoji>🚀</Emoji>
                            {creating ? 'Creating…' : 'Create room'}
                        </Button>
                    </div>
                </section>

                {rooms.data.length > 0 ? (
                    <>
                        <div className="flex items-baseline justify-between gap-3">
                            <h2 className="flex items-center gap-2.5 text-lg font-bold">
                                <EmojiIcon emoji="🌍" tone="clover" />
                                Public rooms
                            </h2>
                            <span className="font-mono text-sm text-muted-foreground tabular-nums">
                                {rooms.total} open
                            </span>
                        </div>
                        <ul className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                            {rooms.data.map((room) => (
                                <RoomCard key={room.id} room={room} />
                            ))}
                        </ul>

                        {rooms.last_page > 1 && (
                            <nav
                                aria-label="Rooms pages"
                                className="flex items-center justify-between gap-3 text-sm"
                            >
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        goToPage(rooms.current_page - 1)
                                    }
                                    disabled={!rooms.prev_page_url}
                                >
                                    <Emoji>👈</Emoji>
                                    Previous
                                </Button>
                                <span className="font-mono text-muted-foreground tabular-nums">
                                    {rooms.current_page} / {rooms.last_page}
                                </span>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        goToPage(rooms.current_page + 1)
                                    }
                                    disabled={!rooms.next_page_url}
                                >
                                    Next
                                    <Emoji>👉</Emoji>
                                </Button>
                            </nav>
                        )}
                    </>
                ) : (
                    <section className="flex flex-1 flex-col items-center justify-center gap-5 rounded-3xl paper-dots px-6 py-14 text-center surface">
                        <div aria-hidden="true" className="flex gap-4 text-5xl">
                            {['🎨', '🙈', '🦉'].map((emoji, index) => (
                                <span
                                    key={emoji}
                                    className="inline-block animate-bob emoji-cutout"
                                    style={{
                                        animationDelay: `${index * 300}ms`,
                                    }}
                                >
                                    {emoji}
                                </span>
                            ))}
                        </div>
                        <div className="space-y-2">
                            <h2 className="text-2xl font-bold">
                                No public rooms right now
                            </h2>
                            <p className="max-w-md text-muted-foreground">
                                Start one and share the room code. You need one
                                friend to begin.
                            </p>
                        </div>
                        <Button
                            size="lg"
                            onClick={createRoom}
                            disabled={creating}
                        >
                            <Emoji>🚀</Emoji>
                            Create room
                        </Button>
                    </section>
                )}
            </div>
        </AppLayout>
    );
}

function RoomCard({ room }: { room: RoomIndexRow }) {
    const { count, cap } = parsePlayers(room.players);
    const full = cap > 0 && count >= cap;
    const shown = Math.min(count, MAX_AVATARS);

    return (
        <li className="flex flex-col overflow-hidden rounded-2xl bg-card surface transition-transform hover:-translate-y-0.5">
            <div
                className={cn(
                    'flex items-center justify-between gap-3 border-b border-border px-5 py-4',
                    TONE_WASH[toneFor(room.id)],
                )}
            >
                <div className="flex -space-x-3" aria-hidden="true">
                    {Array.from({ length: shown }, (_, index) => (
                        <EmojiAvatar
                            key={index}
                            id={`${room.id}:${index}`}
                            className="size-10"
                        />
                    ))}
                    {count > MAX_AVATARS && (
                        <span className="inline-flex size-10 items-center justify-center rounded-full border border-border bg-muted font-mono text-xs font-bold">
                            +{count - MAX_AVATARS}
                        </span>
                    )}
                </div>
                <span className="inline-flex items-center gap-1 rounded-full border border-border bg-card px-2.5 py-0.5 font-mono text-xs font-bold tabular-nums">
                    <span aria-hidden="true">👥</span>
                    <span className="sr-only">Players: </span>
                    {room.players}
                </span>
            </div>
            <div className="min-w-0 px-5 pt-4 pb-4">
                <h3 className="truncate text-lg font-bold">{room.name}</h3>
                <p className="text-sm text-muted-foreground">
                    {full ? 'Full right now' : 'Public room'}
                </p>
            </div>
            <Button
                className="mx-5 mt-auto mb-5 w-auto"
                variant={full ? 'outline' : 'default'}
                disabled={full}
                onClick={() => joinRoom(room.id)}
                aria-label={full ? `${room.name} is full` : `Join ${room.name}`}
            >
                <Emoji>{full ? '🈵' : '🎮'}</Emoji>
                {full ? 'Full' : 'Join'}
            </Button>
        </li>
    );
}

function JoinByCode() {
    const [code, setCode] = React.useState('');
    const [joining, setJoining] = React.useState(false);
    const trimmed = code.trim();

    const submit = async (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!trimmed) return;
        setJoining(true);
        await joinRoom(trimmed);
        setJoining(false);
    };

    return (
        <form onSubmit={submit} className="flex flex-col gap-1.5">
            <label
                htmlFor="room-code"
                className="font-mono text-xs font-semibold tracking-[0.2em] text-muted-foreground uppercase"
            >
                🎟️ Have a room code?
            </label>
            <div className="flex gap-2">
                <Input
                    id="room-code"
                    value={code}
                    onChange={(event) => setCode(event.target.value)}
                    placeholder="Paste it here"
                    autoComplete="off"
                    spellCheck={false}
                    className="h-12 min-w-0 font-mono text-sm sm:w-56"
                />
                <Button
                    type="submit"
                    size="lg"
                    variant="secondary"
                    disabled={!trimmed || joining}
                >
                    Join
                </Button>
            </div>
        </form>
    );
}
