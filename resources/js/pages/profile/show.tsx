import { EmojiAvatar } from '@/components/emoji/emoji-avatar';
import { Emoji, EmojiIcon } from '@/components/emoji/emoji-icon';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { TONE_WASH, toneFor, type Tone } from '@/lib/emoji';
import { cn } from '@/lib/utils';
import { edit, show } from '@/routes/profile';
import { rooms } from '@/routes/room';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { type CSSProperties, type ReactNode } from 'react';

interface DrawingStats {
    turns: number;
    guessed: number;
    unguessed: number;
    guessed_percent: number | null;
    average_seconds_to_first_guess: number | null;
}

interface GuessingStats {
    guesses: number;
    correct: number;
    first: number;
    accuracy_percent: number | null;
    first_guess_percent: number | null;
    average_seconds: number | null;
}

type ProfilePageProps = SharedData & {
    player: {
        id: string;
        name: string;
        is_guest: boolean;
        avatar_url: string | null;
    };
    stats: { games: number; drawing: DrawingStats; guessing: GuessingStats };
    is_self: boolean;
};

/** Meter fill and its lighter track, one hue per section. */
const METER: Partial<Record<Tone, { fill: string; track: string }>> = {
    tangerine: { fill: 'bg-tangerine', track: 'bg-tangerine/20' },
    sky: { fill: 'bg-sky', track: 'bg-sky/20' },
};

const count = (value: number) => value.toLocaleString();
const percent = (value: number) => Math.round(value);
const seconds = (value: number) => value.toFixed(1);
const plural = (value: number, one: string, many: string) =>
    `${count(value)} ${value === 1 ? one : many}`;

export default function PlayerProfile() {
    const { player, stats, is_self } = usePage<ProfilePageProps>().props;
    const { drawing, guessing } = stats;
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Player profile', href: show.url(player.id) },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={is_self ? 'My profile' : `${player.name}'s profile`} />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <section
                    aria-labelledby="player-name"
                    className="overflow-hidden rounded-3xl bg-card surface"
                >
                    <div
                        className={cn(
                            'flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:p-6',
                            TONE_WASH[toneFor(player.id)],
                        )}
                    >
                        <div
                            className="shrink-0 animate-pop-in self-start sm:self-center"
                            style={{ '--tilt': '-4deg' } as CSSProperties}
                        >
                            <EmojiAvatar
                                id={player.id}
                                name={player.name}
                                src={player.avatar_url}
                                className="size-24 border-4 border-card text-5xl shadow-lg sm:size-28 sm:text-6xl"
                            />
                        </div>
                        <div className="min-w-0 flex-1 space-y-3">
                            <p className="font-mono text-xs font-semibold tracking-[0.2em] text-muted-foreground uppercase">
                                👤 Player profile
                            </p>
                            <h1
                                id="player-name"
                                className="font-display text-4xl leading-none break-words sm:text-5xl"
                            >
                                {player.name}
                            </h1>
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1 text-sm font-semibold">
                                    <Emoji>🎮</Emoji>
                                    {plural(stats.games, 'game', 'games')}{' '}
                                    played
                                </span>
                                {player.is_guest && (
                                    <Badge
                                        variant="outline"
                                        className="bg-card"
                                    >
                                        Guest
                                    </Badge>
                                )}
                                {is_self && <Badge>You</Badge>}
                            </div>
                        </div>
                        {is_self && (
                            <Button
                                asChild
                                variant="outline"
                                className="self-start sm:self-center"
                            >
                                <Link href={edit()}>
                                    <Emoji>✏️</Emoji>
                                    Edit profile
                                </Link>
                            </Button>
                        )}
                    </div>
                </section>

                {stats.games === 0 ? (
                    <section className="flex flex-col items-center justify-center gap-5 rounded-3xl paper-dots px-6 py-14 text-center surface">
                        <div aria-hidden="true" className="flex gap-4 text-5xl">
                            {['🎨', '🤔'].map((emoji, index) => (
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
                            <h2 className="text-2xl font-bold">No games yet</h2>
                            <p className="max-w-md text-muted-foreground">
                                {is_self
                                    ? 'Play a game to the end and your drawing and guessing stats show up here.'
                                    : `Stats show up here once ${player.name} plays a game to the end.`}
                            </p>
                        </div>
                        <Button size="lg" asChild>
                            <Link href={rooms()}>
                                <Emoji>🎮</Emoji>
                                Jump into a room
                            </Link>
                        </Button>
                    </section>
                ) : (
                    <div className="grid gap-6 lg:grid-cols-2">
                        <StatSection
                            emoji="🎨"
                            title="Drawing"
                            tone="tangerine"
                        >
                            <StatTile
                                emoji="🖍️"
                                label="Turns drawn"
                                value={count(drawing.turns)}
                                caption={`In ${plural(stats.games, 'game', 'games')}`}
                            />
                            <StatTile
                                emoji="🙌"
                                label="Drawings guessed"
                                value={
                                    drawing.guessed_percent === null
                                        ? null
                                        : percent(drawing.guessed_percent)
                                }
                                unit="%"
                                meter={drawing.guessed_percent}
                                tone="tangerine"
                                caption={
                                    drawing.turns > 0
                                        ? `${count(drawing.guessed)} of ${plural(drawing.turns, 'drawing', 'drawings')}`
                                        : 'No drawings yet'
                                }
                            />
                            <StatTile
                                emoji="⏱️"
                                label="Avg time to first guess"
                                value={
                                    drawing.average_seconds_to_first_guess ===
                                    null
                                        ? null
                                        : seconds(
                                              drawing.average_seconds_to_first_guess,
                                          )
                                }
                                unit="s"
                                caption={
                                    drawing.guessed > 0
                                        ? 'Until someone gets the drawing'
                                        : 'Nobody has guessed a drawing yet'
                                }
                            />
                            <StatTile
                                emoji="🙈"
                                label="Stumped everyone"
                                value={count(drawing.unguessed)}
                                unit="×"
                                caption="Drawings nobody guessed"
                            />
                        </StatSection>

                        <StatSection emoji="🤔" title="Guessing" tone="sky">
                            <StatTile
                                emoji="✅"
                                label="Correct guesses"
                                value={count(guessing.correct)}
                                caption={`${plural(guessing.guesses, 'guess', 'guesses')} in total`}
                            />
                            <StatTile
                                emoji="🎯"
                                label="Accuracy"
                                value={
                                    guessing.accuracy_percent === null
                                        ? null
                                        : percent(guessing.accuracy_percent)
                                }
                                unit="%"
                                meter={guessing.accuracy_percent}
                                tone="sky"
                                caption={
                                    guessing.guesses > 0
                                        ? `${count(guessing.correct)} of ${plural(guessing.guesses, 'guess', 'guesses')} right`
                                        : 'No guesses yet'
                                }
                            />
                            <StatTile
                                emoji="⚡"
                                label="First to guess"
                                value={count(guessing.first)}
                                unit="×"
                                caption={
                                    guessing.first_guess_percent === null
                                        ? 'Beat everyone to the answer'
                                        : `${percent(guessing.first_guess_percent)}% of correct guesses`
                                }
                            />
                            <StatTile
                                emoji="⏱️"
                                label="Avg time to guess"
                                value={
                                    guessing.average_seconds === null
                                        ? null
                                        : seconds(guessing.average_seconds)
                                }
                                unit="s"
                                caption={
                                    guessing.correct > 0
                                        ? 'From the start of the turn'
                                        : 'No correct guesses yet'
                                }
                            />
                        </StatSection>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}

function StatSection({
    emoji,
    title,
    tone,
    children,
}: {
    emoji: string;
    title: string;
    tone: Tone;
    children: ReactNode;
}) {
    const headingId = `${title.toLowerCase()}-stats`;

    return (
        <section
            aria-labelledby={headingId}
            className="rounded-3xl bg-card p-5 surface sm:p-6"
        >
            <h2
                id={headingId}
                className="mb-5 flex items-center gap-2.5 text-xl font-bold"
            >
                <EmojiIcon emoji={emoji} tone={tone} />
                {title}
            </h2>
            <dl className="grid gap-3 sm:grid-cols-2">{children}</dl>
        </section>
    );
}

function StatTile({
    emoji,
    label,
    value,
    unit,
    caption,
    meter,
    tone,
}: {
    emoji: string;
    label: string;
    /** null while there's nothing to compute it from. */
    value: string | number | null;
    unit?: string;
    caption?: string;
    /** 0-100; draws a bar under the value. */
    meter?: number | null;
    tone?: Tone;
}) {
    const colors = tone ? METER[tone] : undefined;

    return (
        <div className="flex flex-col gap-1 rounded-2xl border border-border p-4">
            <dt className="flex items-center gap-1.5 text-sm font-semibold text-muted-foreground">
                <Emoji>{emoji}</Emoji>
                {label}
            </dt>
            <dd className="text-3xl font-bold">
                {value === null ? (
                    <span className="text-muted-foreground">
                        <span aria-hidden="true">–</span>
                        <span className="sr-only">Not enough games yet</span>
                    </span>
                ) : (
                    <>
                        {value}
                        {unit && (
                            <span className="ml-0.5 text-lg text-muted-foreground">
                                {unit}
                            </span>
                        )}
                    </>
                )}
            </dd>
            {colors && meter != null && (
                <dd
                    aria-hidden="true"
                    className={cn(
                        'mt-1 h-2 overflow-hidden rounded-full',
                        colors.track,
                    )}
                >
                    <div
                        className={cn('h-full rounded-full', colors.fill)}
                        style={{ width: `${Math.min(100, meter)}%` }}
                    />
                </dd>
            )}
            {caption && (
                <dd className="mt-auto pt-1 text-sm text-muted-foreground">
                    {caption}
                </dd>
            )}
        </div>
    );
}
