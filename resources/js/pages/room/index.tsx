import { EmojiAvatar } from '@/components/emoji/emoji-avatar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { generateRoomName } from '@/lib/utils';
import { joinRoom } from '@/requests/room/room';
import { rooms as roomsIndex } from '@/routes/room';
import {
    type BreadcrumbItem,
    type PaginatedResponse,
    type RoomIndexRow,
    type SharedData,
} from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Plus } from 'lucide-react';
import * as React from 'react';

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
    const { rooms } = usePage<RoomIndexPageProps>().props;
    const [creating, setCreating] = React.useState(false);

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
                            <Plus />
                            {creating ? 'Creating…' : 'Create room'}
                        </Button>
                    </div>
                </section>

                {rooms.data.length > 0 ? (
                    <>
                        <div className="flex items-baseline justify-between gap-3">
                            <h2 className="text-lg font-bold">Public rooms</h2>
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
                                    <ChevronLeft />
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
                                    <ChevronRight />
                                </Button>
                            </nav>
                        )}
                    </>
                ) : (
                    <section className="flex flex-1 flex-col items-center justify-center gap-5 rounded-3xl paper-dots px-6 py-14 text-center sticker">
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
                            <Plus />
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
        <li className="flex flex-col gap-4 rounded-2xl bg-card p-5 sticker transition-transform hover:-translate-y-0.5">
            <div className="flex items-center justify-between gap-3">
                <div className="flex -space-x-3" aria-hidden="true">
                    {Array.from({ length: shown }, (_, index) => (
                        <EmojiAvatar
                            key={index}
                            id={`${room.id}:${index}`}
                            className="size-10"
                        />
                    ))}
                    {count > MAX_AVATARS && (
                        <span className="inline-flex size-10 items-center justify-center rounded-full border-2 border-sticker bg-muted font-mono text-xs font-bold">
                            +{count - MAX_AVATARS}
                        </span>
                    )}
                </div>
                <span className="inline-flex items-center gap-1 rounded-full border-2 border-sticker px-2.5 py-0.5 font-mono text-xs font-bold tabular-nums">
                    <span aria-hidden="true">👥</span>
                    <span className="sr-only">Players: </span>
                    {room.players}
                </span>
            </div>
            <div className="min-w-0">
                <h3 className="truncate text-lg font-bold">{room.name}</h3>
                <p className="text-sm text-muted-foreground">
                    {full ? 'Full right now' : 'Public room'}
                </p>
            </div>
            <Button
                className="mt-auto w-full"
                variant={full ? 'outline' : 'default'}
                disabled={full}
                onClick={() => joinRoom(room.id)}
                aria-label={full ? `${room.name} is full` : `Join ${room.name}`}
            >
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
                Have a room code?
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
