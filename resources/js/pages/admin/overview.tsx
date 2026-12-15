import AdminSessionController from '@/actions/App/Http/Controllers/Admin/AdminSessionController';
import AppLogoIcon from '@/components/app-logo-icon';
import { EmojiAvatar } from '@/components/emoji/emoji-avatar';
import { Emoji, EmojiIcon } from '@/components/emoji/emoji-icon';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { type Tone } from '@/lib/emoji';
import { cn } from '@/lib/utils';
import { Head, Link, router } from '@inertiajs/react';
import { type ReactNode, useCallback, useEffect, useState } from 'react';

interface GuessingStats {
    guesses: number;
    correct: number;
    first: number;
    seconds: number;
    accuracy_percent: number | null;
    first_guess_percent: number | null;
    average_seconds: number | null;
}

interface DrawingStats {
    turns: number;
    guessed: number;
    unguessed: number;
    first_guess_seconds: number;
    guessed_percent: number | null;
    average_seconds_to_first_guess: number | null;
}

interface UserStats {
    games: number;
    drawing: DrawingStats;
    guessing: GuessingStats;
}

interface TopPlayer {
    id: string;
    name: string;
    is_guest: boolean;
    stats: UserStats;
    avatar: string | null;
}

interface AdminRoom {
    id: string;
    name: string;
    owner: string | null;
    players: number;
    cap: number;
    public: boolean;
    in_game: boolean;
    round: number | null;
    rounds: number;
    turn_in_round: number | null;
    turns_in_round: number | null;
    created_at: string | null;
}

interface Overview {
    rooms: AdminRoom[];
    rooms_in_game: number;
    players_in_rooms: number;
    registered_users: number;
    guest_users: number;
    new_accounts_this_week: number;
    stats: UserStats;
    top_by_games: TopPlayer[];
    top_by_correct: TopPlayer[];
    terms_total: number;
    terms_by_difficulty: Record<string, number>;
    terms_by_category: Record<string, number>;
    generated_at: string;
}

const REFRESH_MS = 15_000;

const count = new Intl.NumberFormat(undefined, {
    notation: 'compact',
    maximumFractionDigits: 1,
});
const percent = (value: number | null) =>
    value === null ? '–' : `${Math.round(value)}%`;
const seconds = (value: number | null) =>
    value === null ? '–' : `${value.toFixed(1)} s`;

// One series, one hue: the light step reads on white, the darker step on the dark card.
const BAR = 'bg-sky in-[.dark]:bg-[#3b94d9]';
const TRACK = 'bg-sky/15';

export default function AdminOverview({ overview }: { overview: Overview }) {
    const [refreshing, setRefreshing] = useState(false);

    const refresh = useCallback(() => {
        router.reload({
            only: ['overview'],
            onStart: () => setRefreshing(true),
            onFinish: () => setRefreshing(false),
        });
    }, []);

    useEffect(() => {
        const timer = setInterval(() => {
            if (document.visibilityState === 'visible') refresh();
        }, REFRESH_MS);
        return () => clearInterval(timer);
    }, [refresh]);

    const { stats } = overview;
    const lobbies = overview.rooms.length - overview.rooms_in_game;

    return (
        <>
            <Head title="Admin overview" />
            <div className="min-h-svh bg-background text-foreground">
                <header className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6">
                    <div className="flex items-center gap-3">
                        <AppLogoIcon className="size-9" />
                        <div>
                            <h1 className="font-display text-xl leading-tight">
                                Admin overview
                            </h1>
                            <p className="text-xs text-muted-foreground">
                                Updated{' '}
                                <time dateTime={overview.generated_at}>
                                    {new Date(
                                        overview.generated_at,
                                    ).toLocaleTimeString()}
                                </time>{' '}
                                · refreshes every 15 s
                            </p>
                        </div>
                    </div>
                    <div className="flex items-center gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={refresh}
                            disabled={refreshing}
                        >
                            <Emoji
                                className={cn(
                                    refreshing &&
                                        'animate-spin motion-reduce:animate-none',
                                )}
                            >
                                🔄
                            </Emoji>
                            Refresh
                        </Button>
                        <Button variant="ghost" size="sm" asChild>
                            <Link
                                href={AdminSessionController.destroy()}
                                as="button"
                            >
                                <Emoji>🚪</Emoji>
                                Log out
                            </Link>
                        </Button>
                    </div>
                </header>

                <main
                    className={cn(
                        'mx-auto max-w-6xl space-y-8 px-4 pb-16 transition-opacity sm:px-6',
                        refreshing && 'opacity-60',
                    )}
                    aria-busy={refreshing}
                >
                    <section
                        aria-label="Right now"
                        className="grid grid-cols-2 gap-3 md:grid-cols-5"
                    >
                        <StatTile
                            emoji="🏠"
                            tone="sky"
                            label="Live rooms"
                            value={overview.rooms.length}
                            note={`${overview.rooms_in_game} in game · ${lobbies} in lobby`}
                        />
                        <StatTile
                            emoji="🎮"
                            tone="sun"
                            label="Players in rooms"
                            value={overview.players_in_rooms}
                        />
                        <StatTile
                            emoji="👤"
                            tone="clover"
                            label="Accounts"
                            value={overview.registered_users}
                            note={`${overview.new_accounts_this_week} new this week`}
                        />
                        <StatTile
                            emoji="👻"
                            tone="grape"
                            label="Guests"
                            value={overview.guest_users}
                        />
                        <StatTile
                            emoji="🏁"
                            tone="tangerine"
                            label="Games played"
                            value={stats.games}
                            note="counted once per player"
                            className="col-span-2 md:col-span-1"
                        />
                    </section>

                    <Panel emoji="🏠" tone="sky" title="Live rooms">
                        <RoomsTable rooms={overview.rooms} />
                    </Panel>

                    <div className="grid gap-8 lg:grid-cols-2">
                        <Panel emoji="🔤" tone="sky" title="Guessing, all time">
                            <dl className="grid grid-cols-2 gap-3 p-4">
                                <Figure
                                    label="Guesses"
                                    value={count.format(stats.guessing.guesses)}
                                />
                                <Figure
                                    label="Correct"
                                    value={count.format(stats.guessing.correct)}
                                    note={`${percent(stats.guessing.accuracy_percent)} accuracy`}
                                />
                                <Figure
                                    label="First to guess"
                                    value={count.format(stats.guessing.first)}
                                    note={`${percent(stats.guessing.first_guess_percent)} of correct guesses`}
                                />
                                <Figure
                                    label="Time to guess"
                                    value={seconds(
                                        stats.guessing.average_seconds,
                                    )}
                                    note="on average"
                                />
                            </dl>
                        </Panel>
                        <Panel emoji="🎨" tone="sun" title="Drawing, all time">
                            <dl className="grid grid-cols-2 gap-3 p-4">
                                <Figure
                                    label="Turns drawn"
                                    value={count.format(stats.drawing.turns)}
                                />
                                <Figure
                                    label="Guessed by someone"
                                    value={percent(
                                        stats.drawing.guessed_percent,
                                    )}
                                    note={`${count.format(stats.drawing.guessed)} turns`}
                                />
                                <Figure
                                    label="Nobody guessed"
                                    value={count.format(
                                        stats.drawing.unguessed,
                                    )}
                                    note="turns"
                                />
                                <Figure
                                    label="Time to first guess"
                                    value={seconds(
                                        stats.drawing
                                            .average_seconds_to_first_guess,
                                    )}
                                    note="on average"
                                />
                            </dl>
                        </Panel>
                    </div>

                    <div className="grid gap-8 lg:grid-cols-2">
                        <Panel emoji="🏆" tone="sun" title="Most games played">
                            <Leaderboard
                                players={overview.top_by_games}
                                metric="Games"
                                value={(player) => player.stats.games}
                            />
                        </Panel>
                        <Panel
                            emoji="🎯"
                            tone="clover"
                            title="Most correct guesses"
                        >
                            <Leaderboard
                                players={overview.top_by_correct}
                                metric="Correct"
                                value={(player) =>
                                    player.stats.guessing.correct
                                }
                            />
                        </Panel>
                    </div>

                    <div className="grid gap-8 lg:grid-cols-2">
                        <Panel
                            emoji="📚"
                            tone="grape"
                            title="Terms by difficulty"
                            aside={`${count.format(overview.terms_total)} terms`}
                        >
                            <BarTable
                                label="Difficulty"
                                counts={overview.terms_by_difficulty}
                                total={overview.terms_total}
                            />
                        </Panel>
                        <Panel
                            emoji="🗂️"
                            tone="grape"
                            title="Terms by category"
                            aside={`${count.format(overview.terms_total)} terms`}
                        >
                            <BarTable
                                label="Category"
                                counts={overview.terms_by_category}
                                total={overview.terms_total}
                            />
                        </Panel>
                    </div>
                </main>
            </div>
        </>
    );
}

function StatTile({
    emoji,
    tone,
    label,
    value,
    note,
    className,
}: {
    emoji: string;
    tone: Tone;
    label: string;
    value: number;
    note?: string;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'flex flex-col gap-2 rounded-2xl bg-card p-4 surface',
                className,
            )}
        >
            <div className="flex items-center gap-2 text-sm font-semibold text-muted-foreground">
                <EmojiIcon emoji={emoji} tone={tone} size="xs" />
                {label}
            </div>
            <div className="text-3xl font-bold">{count.format(value)}</div>
            {note && (
                <div className="text-xs text-muted-foreground">{note}</div>
            )}
        </div>
    );
}

function Figure({
    label,
    value,
    note,
}: {
    label: string;
    value: string;
    note?: string;
}) {
    return (
        <div className="rounded-xl bg-muted/60 p-3">
            <dt className="text-xs font-semibold text-muted-foreground">
                {label}
            </dt>
            <dd className="mt-1 text-2xl font-bold">{value}</dd>
            {note && <dd className="text-xs text-muted-foreground">{note}</dd>}
        </div>
    );
}

function Panel({
    emoji,
    tone,
    title,
    aside,
    children,
}: {
    emoji: string;
    tone: Tone;
    title: string;
    aside?: string;
    children: ReactNode;
}) {
    return (
        <section className="overflow-hidden rounded-2xl bg-card surface">
            <header className="flex items-center justify-between gap-2 border-b border-border px-4 py-3">
                <h2 className="flex items-center gap-2 font-bold">
                    <EmojiIcon emoji={emoji} tone={tone} size="xs" />
                    {title}
                </h2>
                {aside && (
                    <span className="text-xs font-semibold text-muted-foreground">
                        {aside}
                    </span>
                )}
            </header>
            {children}
        </section>
    );
}

function Empty({ children }: { children: ReactNode }) {
    return (
        <p className="px-4 py-8 text-center text-sm text-muted-foreground">
            {children}
        </p>
    );
}

const TH = 'px-4 py-2 text-left text-xs font-semibold text-muted-foreground';
const TD = 'px-4 py-2.5';

function RoomsTable({ rooms }: { rooms: AdminRoom[] }) {
    if (rooms.length === 0) {
        return (
            <Empty>
                No rooms right now. They show up here as soon as someone creates
                one.
            </Empty>
        );
    }

    return (
        <div className="overflow-x-auto">
            <table className="w-full min-w-[40rem] text-sm">
                <thead className="border-b border-border">
                    <tr>
                        <th className={TH}>Room</th>
                        <th className={TH}>Owner</th>
                        <th className={TH}>Players</th>
                        <th className={TH}>State</th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-border">
                    {rooms.map((room) => (
                        <tr key={room.id}>
                            <td className={cn(TD, 'font-semibold')}>
                                <span className="flex items-center gap-1.5">
                                    {room.name}
                                    {!room.public && (
                                        <Emoji label="Private room">🔒</Emoji>
                                    )}
                                </span>
                            </td>
                            <td className={TD}>
                                {room.owner ?? (
                                    <span className="text-muted-foreground">
                                        –
                                    </span>
                                )}
                            </td>
                            <td className={TD}>
                                <SeatMeter
                                    players={room.players}
                                    cap={room.cap}
                                />
                            </td>
                            <td className={TD}>
                                {room.in_game ? (
                                    <span className="flex items-center gap-1.5">
                                        <Emoji>🎨</Emoji>
                                        <span>
                                            In game · round {room.round}/
                                            {room.rounds} · turn{' '}
                                            {room.turn_in_round}/
                                            {room.turns_in_round}
                                        </span>
                                    </span>
                                ) : (
                                    <span className="flex items-center gap-1.5 text-muted-foreground">
                                        <Emoji>⏳</Emoji>
                                        In lobby
                                    </span>
                                )}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

/** Seats taken against the room's cap: a same-hue meter plus the numbers. */
function SeatMeter({ players, cap }: { players: number; cap: number }) {
    const share = cap > 0 ? Math.min(players / cap, 1) : 0;

    return (
        <span className="flex items-center gap-2">
            <span
                role="meter"
                aria-valuemin={0}
                aria-valuemax={cap}
                aria-valuenow={players}
                aria-label={`${players} of ${cap} seats taken`}
                className={cn('h-2 w-20 overflow-hidden rounded-full', TRACK)}
            >
                <span
                    className={cn('block h-full rounded-full', BAR)}
                    style={{ width: `${share * 100}%` }}
                />
            </span>
            <span className="font-mono text-xs tabular-nums">
                {players}/{cap}
            </span>
        </span>
    );
}

function Leaderboard({
    players,
    metric,
    value,
}: {
    players: TopPlayer[];
    metric: string;
    value: (player: TopPlayer) => number;
}) {
    if (players.length === 0) {
        return <Empty>No finished games yet.</Empty>;
    }

    return (
        <table className="w-full text-sm">
            <thead className="border-b border-border">
                <tr>
                    <th className={cn(TH, 'w-10')}>#</th>
                    <th className={TH}>Player</th>
                    <th className={cn(TH, 'text-right')}>{metric}</th>
                    <th className={cn(TH, 'text-right')}>Accuracy</th>
                </tr>
            </thead>
            <tbody className="divide-y divide-border">
                {players.map((player, index) => (
                    <tr key={player.id}>
                        <td
                            className={cn(
                                TD,
                                'font-mono text-xs text-muted-foreground tabular-nums',
                            )}
                        >
                            {index + 1}
                        </td>
                        <td className={TD}>
                            <span className="flex min-w-0 items-center gap-2">
                                <EmojiAvatar
                                    id={player.id}
                                    src={player.avatar}
                                    className="size-7 text-sm"
                                />
                                <span className="truncate font-semibold">
                                    {player.name}
                                </span>
                                {player.is_guest && (
                                    <Badge variant="outline">Guest</Badge>
                                )}
                            </span>
                        </td>
                        <td className={cn(TD, 'text-right tabular-nums')}>
                            {value(player).toLocaleString()}
                        </td>
                        <td
                            className={cn(
                                TD,
                                'text-right text-muted-foreground tabular-nums',
                            )}
                        >
                            {percent(player.stats.guessing.accuracy_percent)}
                        </td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}

/** A table whose count column carries a bar: the numbers stay readable without the chart. */
function BarTable({
    label,
    counts,
    total,
}: {
    label: string;
    counts: Record<string, number>;
    total: number;
}) {
    const rows = Object.entries(counts);
    const max = Math.max(1, ...rows.map(([, value]) => value));

    if (total === 0) {
        return (
            <Empty>
                No terms yet. Seed them with{' '}
                <code className="font-mono">
                    php artisan db:seed --class=TermSeeder
                </code>
                .
            </Empty>
        );
    }

    return (
        <table className="w-full text-sm">
            <thead className="sr-only">
                <tr>
                    <th>{label}</th>
                    <th>Share</th>
                    <th>Terms</th>
                </tr>
            </thead>
            <tbody>
                {rows.map(([name, value]) => {
                    const share = total > 0 ? value / total : 0;
                    return (
                        <tr
                            key={name}
                            title={`${name}: ${value.toLocaleString()} terms (${Math.round(share * 100)}%)`}
                        >
                            <td className="w-32 px-4 py-2 font-semibold capitalize">
                                {name}
                            </td>
                            <td className="py-2">
                                <span className="block h-3">
                                    <span
                                        className={cn(
                                            'block h-full rounded-r-[4px]',
                                            BAR,
                                        )}
                                        style={{
                                            width: `${(value / max) * 100}%`,
                                        }}
                                    />
                                </span>
                            </td>
                            <td className="w-24 px-4 py-2 text-right tabular-nums">
                                {value.toLocaleString()}
                                <span className="ml-1.5 text-xs text-muted-foreground">
                                    {Math.round(share * 100)}%
                                </span>
                            </td>
                        </tr>
                    );
                })}
            </tbody>
        </table>
    );
}
