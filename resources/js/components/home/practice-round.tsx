import { CountdownRing } from '@/components/emoji/countdown-ring';
import { EmojiAvatar } from '@/components/emoji/emoji-avatar';
import {
    EmojiBurstLayer,
    useEmojiBursts,
} from '@/components/emoji/emoji-burst';
import { HintTiles } from '@/components/emoji/hint-tiles';
import { RoomChatMessageForm } from '@/components/room/room-chat-message-form';
import {
    RoundAnnouncement,
    RoundOverlay,
} from '@/components/room/round-overlay';
import { hintWords, revealHint, roundTone } from '@/lib/emoji';
import { cn } from '@/lib/utils';
import { FormEvent, useCallback, useEffect, useRef, useState } from 'react';

/*
 * A self-contained, single-player round that plays like the real game: an
 * artist stamps emoji onto the board, letters drop in, other players guess.
 * Everyone except the visitor is scripted.
 */

const ROUND_SECONDS = 30;
const STROKE_EVERY_SECONDS = 1.4;
const HINT_EVERY_SECONDS = 6;
const TICK_MS = 200;
const POP_SECONDS = 2.4;
const BUBBLE_SECONDS = 6;
const NEXT_ROUND_DELAY_MS = 1800;

interface Stroke {
    emoji: string;
    /** Position and size as percentages of the board width. */
    x: number;
    y: number;
    size: number;
    tilt?: number;
}

interface ScriptedGuess {
    at: number;
    player: Player;
    text?: string;
    correct?: boolean;
}

interface Player {
    id: string;
    name: string;
}

interface Puzzle {
    term: string;
    artist: Player;
    strokes: Stroke[];
    guesses: ScriptedGuess[];
}

const MIRA = { id: 'demo-mira', name: 'Mira' };
const TOMAS = { id: 'demo-tomas', name: 'Tomás' };
const ADA = { id: 'demo-ada', name: 'Ada' };
const GUEST = { id: 'demo-guest', name: 'Guest_7Q2K' };

// Phrases come from the real term list.
const PUZZLES: Puzzle[] = [
    {
        term: 'night owl',
        artist: MIRA,
        strokes: [
            { emoji: '🌙', x: 78, y: 22, size: 17, tilt: -12 },
            { emoji: '🦉', x: 46, y: 54, size: 28 },
            { emoji: '⭐', x: 18, y: 20, size: 8 },
            { emoji: '✨', x: 88, y: 58, size: 9 },
            { emoji: '🌳', x: 16, y: 74, size: 20 },
        ],
        guesses: [
            { at: 5, player: ADA, text: 'moon' },
            { at: 9, player: TOMAS, text: 'owl' },
            { at: 14, player: GUEST, text: 'bird night' },
            { at: 19, player: ADA, text: 'night bird' },
            { at: 23, player: TOMAS, correct: true },
        ],
    },
    {
        term: 'honey bee',
        artist: TOMAS,
        strokes: [
            { emoji: '🍯', x: 38, y: 60, size: 26 },
            { emoji: '🐝', x: 68, y: 30, size: 18, tilt: -18 },
            { emoji: '🌼', x: 82, y: 74, size: 14 },
            { emoji: '🐝', x: 20, y: 26, size: 10, tilt: 12 },
        ],
        guesses: [
            { at: 6, player: ADA, text: 'bee' },
            { at: 11, player: MIRA, text: 'honey pot' },
            { at: 16, player: GUEST, text: 'bumble bee' },
            { at: 21, player: MIRA, correct: true },
        ],
    },
    {
        term: 'paper plane',
        artist: ADA,
        strokes: [
            { emoji: '📄', x: 28, y: 66, size: 22, tilt: -8 },
            { emoji: '✈️', x: 62, y: 40, size: 26, tilt: -20 },
            { emoji: '💨', x: 34, y: 30, size: 12 },
            { emoji: '☁️', x: 84, y: 18, size: 14 },
        ],
        guesses: [
            { at: 5, player: TOMAS, text: 'airplane' },
            { at: 10, player: MIRA, text: 'paper airplane' },
            { at: 15, player: GUEST, text: 'origami' },
            { at: 22, player: GUEST, correct: true },
        ],
    },
    {
        term: 'piggy bank',
        artist: GUEST,
        strokes: [
            { emoji: '🐷', x: 46, y: 50, size: 30 },
            { emoji: '🪙', x: 76, y: 24, size: 12, tilt: 15 },
            { emoji: '🏦', x: 18, y: 72, size: 18 },
            { emoji: '💰', x: 80, y: 72, size: 14 },
        ],
        guesses: [
            { at: 6, player: MIRA, text: 'pig money' },
            { at: 12, player: TOMAS, text: 'savings' },
            { at: 17, player: ADA, text: 'money pig' },
        ],
    },
    {
        term: 'thunder storm',
        artist: MIRA,
        strokes: [
            { emoji: '⛈️', x: 40, y: 34, size: 26 },
            { emoji: '⚡', x: 66, y: 64, size: 20, tilt: 10 },
            { emoji: '🌧️', x: 18, y: 70, size: 16 },
            { emoji: '⚡', x: 84, y: 28, size: 12, tilt: -10 },
        ],
        guesses: [
            { at: 5, player: GUEST, text: 'rain' },
            { at: 9, player: TOMAS, text: 'lightning' },
            { at: 14, player: ADA, text: 'storm cloud' },
            { at: 24, player: ADA, correct: true },
        ],
    },
    {
        term: 'book worm',
        artist: TOMAS,
        strokes: [
            { emoji: '📚', x: 40, y: 62, size: 28 },
            { emoji: '🐛', x: 64, y: 34, size: 18, tilt: -10 },
            { emoji: '👓', x: 24, y: 26, size: 13, tilt: 8 },
            { emoji: '🍎', x: 82, y: 72, size: 12 },
        ],
        guesses: [
            { at: 6, player: GUEST, text: 'caterpillar' },
            { at: 12, player: ADA, text: 'reading bug' },
            { at: 16, player: MIRA, text: 'nerd' },
            { at: 21, player: MIRA, correct: true },
        ],
    },
];

const normalize = (value: string) => value.toLowerCase().replace(/[^a-z]/g, '');

const pointsFor = (secondsLeft: number, first: boolean) =>
    Math.round((50 + 450 * (secondsLeft / ROUND_SECONDS)) / 10) * 10 +
    (first ? 100 : 0);

const announcementFor = (
    index: number,
    previousTerm?: string,
): RoundAnnouncement => ({
    kind: 'round',
    round: (index % PUZZLES.length) + 1,
    totalRounds: PUZZLES.length,
    artist: PUZZLES[index % PUZZLES.length].artist,
    isArtist: false,
    previousTerm,
});

interface VisitorGuess {
    at: number;
    text: string;
}

interface PracticeRoundProps {
    player: Player;
    className?: string;
}

export function PracticeRound({ player, className }: PracticeRoundProps) {
    const [index, setIndex] = useState(0);
    const [elapsed, setElapsed] = useState(0);
    const [solvedAt, setSolvedAt] = useState<number | null>(null);
    const [earned, setEarned] = useState<number | null>(null);
    const [score, setScore] = useState(0);
    const [visitorGuesses, setVisitorGuesses] = useState<VisitorGuess[]>([]);
    const [guess, setGuess] = useState('');
    const [shakeKey, setShakeKey] = useState(0);
    const [visible, setVisible] = useState(true);
    const [announcement, setAnnouncement] = useState<RoundAnnouncement | null>(
        () => announcementFor(0),
    );
    const cardRef = useRef<HTMLDivElement>(null);
    const boardRef = useRef<HTMLDivElement>(null);
    const solvedTimer = useRef<ReturnType<typeof setTimeout>>(undefined);
    const { bursts, fireAt } = useEmojiBursts();

    const puzzle = PUZZLES[index % PUZZLES.length];
    const roundOver = solvedAt !== null || elapsed >= ROUND_SECONDS;
    const running = visible && announcement === null && !roundOver;
    const secondsLeft = Math.max(0, ROUND_SECONDS - elapsed);
    const botWinner = puzzle.guesses.find(
        (item) => item.correct && item.at <= elapsed,
    );

    useEffect(() => {
        const node = cardRef.current;
        if (!node || typeof IntersectionObserver === 'undefined') return;
        const observer = new IntersectionObserver(
            ([entry]) => setVisible(entry.isIntersecting && !document.hidden),
            {
                threshold: 0.35,
            },
        );
        observer.observe(node);
        const onVisibility = () =>
            setVisible(
                !document.hidden && node.getBoundingClientRect().bottom > 0,
            );
        document.addEventListener('visibilitychange', onVisibility);
        return () => {
            observer.disconnect();
            document.removeEventListener('visibilitychange', onVisibility);
        };
    }, []);

    useEffect(() => {
        if (!running) return;
        const timer = setInterval(
            () =>
                setElapsed((value) =>
                    Math.min(ROUND_SECONDS, value + TICK_MS / 1000),
                ),
            TICK_MS,
        );
        return () => clearInterval(timer);
    }, [running]);

    const goToNextRound = useCallback(() => {
        clearTimeout(solvedTimer.current);
        setAnnouncement(announcementFor(index + 1, puzzle.term));
    }, [index, puzzle.term]);

    useEffect(() => () => clearTimeout(solvedTimer.current), []);

    // Time ran out without the visitor solving it: reveal and move on.
    useEffect(() => {
        if (
            elapsed < ROUND_SECONDS ||
            solvedAt !== null ||
            announcement !== null
        )
            return;
        const timer = setTimeout(goToNextRound, 600);
        return () => clearTimeout(timer);
    }, [elapsed, solvedAt, announcement, goToNextRound]);

    // Dismissing a between-rounds announcement (one that reveals the last
    // phrase) moves on to the next puzzle; the opening one just starts play.
    const startNextRound = useCallback(() => {
        if (announcement?.previousTerm) {
            setIndex((value) => value + 1);
            setElapsed(0);
            setSolvedAt(null);
            setEarned(null);
            setVisitorGuesses([]);
        }
        setAnnouncement(null);
    }, [announcement]);

    const submitGuess = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const text = guess.trim();
        if (!text || roundOver) return;
        setGuess('');

        if (normalize(text) === normalize(puzzle.term)) {
            const points = pointsFor(secondsLeft, !botWinner);
            setSolvedAt(elapsed);
            setEarned(points);
            setScore((value) => value + points);
            fireAt(boardRef.current, { count: 26, spread: 220 });
            solvedTimer.current = setTimeout(
                goToNextRound,
                NEXT_ROUND_DELAY_MS,
            );
            return;
        }

        setVisitorGuesses((prev) => [...prev, { at: elapsed, text }]);
        setShakeKey((key) => key + 1);
    };

    const placed =
        elapsed === 0
            ? []
            : puzzle.strokes.slice(
                  0,
                  Math.floor(elapsed / STROKE_EVERY_SECONDS) + 1,
              );
    const revealed = Math.floor(elapsed / HINT_EVERY_SECONDS);
    const bubbles = [
        ...puzzle.guesses
            .filter((item) => item.at <= elapsed && !item.correct)
            .map((item) => ({
                at: item.at,
                player: item.player,
                text: item.text ?? '',
            })),
        ...visitorGuesses.map((item) => ({ ...item, player })),
    ]
        .filter((item) => elapsed - item.at < BUBBLE_SECONDS)
        .sort((a, b) => a.at - b.at)
        .slice(-3);
    const showBotPop = botWinner && elapsed - botWinner.at < POP_SECONDS;

    return (
        <div
            ref={cardRef}
            className={cn(
                'relative rounded-[1.75rem] bg-card p-3 surface sm:p-4',
                className,
            )}
            style={
                {
                    '--round': `var(--${roundTone((index % PUZZLES.length) + 1)})`,
                } as React.CSSProperties
            }
        >
            <div className="flex items-center gap-3 px-1 pb-3">
                <div className="min-w-0 flex-1">
                    <div className="font-mono text-[0.65rem] font-semibold tracking-[0.2em] text-muted-foreground uppercase">
                        🎯 Practice round
                    </div>
                    <div className="truncate text-sm font-semibold">
                        <span className="font-bold">{puzzle.artist.name}</span>{' '}
                        is drawing
                    </div>
                </div>
                <div
                    className="keycap rounded-full bg-[var(--round)] px-3 py-1 font-mono text-xs font-bold text-ink tabular-nums"
                    aria-label={`Your practice score: ${score} points`}
                >
                    {score} pts
                </div>
                <CountdownRing
                    seconds={Math.ceil(secondsLeft)}
                    duration={ROUND_SECONDS}
                    size={48}
                />
            </div>

            <HintTiles
                words={hintWords(
                    revealHint(puzzle.term, solvedAt !== null ? 99 : revealed),
                )}
                className="pb-3"
            />

            <div
                ref={boardRef}
                className="[container-type:inline-size] relative aspect-[4/3] overflow-hidden rounded-2xl paper-dots outline-4 outline-[var(--round)] transition-[outline-color] duration-500"
            >
                {placed.map((stroke, strokeIndex) => (
                    <span
                        key={`${index}-${strokeIndex}`}
                        aria-hidden="true"
                        className="absolute -translate-x-1/2 -translate-y-1/2 leading-none"
                        style={{
                            left: `${stroke.x}%`,
                            top: `${stroke.y}%`,
                            fontSize: `${stroke.size}cqw`,
                        }}
                    >
                        <span
                            className="block animate-pop-in"
                            style={
                                {
                                    '--tilt': `${stroke.tilt ?? 0}deg`,
                                } as React.CSSProperties
                            }
                        >
                            {stroke.emoji}
                        </span>
                    </span>
                ))}

                <div
                    className="absolute bottom-2 left-2 flex max-w-[75%] flex-col items-start gap-1.5"
                    aria-hidden="true"
                >
                    {bubbles.map((bubble) => (
                        <div
                            key={`${bubble.player.id}-${bubble.at}`}
                            className="flex items-center gap-1.5 rounded-full border border-border bg-card py-0.5 pr-3 pl-0.5 text-xs font-semibold duration-200 animate-in fade-in slide-in-from-bottom-2"
                        >
                            <EmojiAvatar
                                id={bubble.player.id}
                                className="size-6 border text-xs"
                            />
                            <span className="font-bold">
                                {bubble.player.id === player.id
                                    ? 'You'
                                    : bubble.player.name}
                            </span>
                            <span className="truncate text-muted-foreground">
                                {bubble.text}
                            </span>
                        </div>
                    ))}
                </div>

                <div
                    role="status"
                    aria-live="polite"
                    className="pointer-events-none absolute inset-0"
                >
                    {showBotPop && (
                        <div className="absolute inset-x-0 top-2 flex justify-center">
                            <div className="flex animate-pop-in items-center gap-2 rounded-full bg-card px-3 py-1 text-sm font-bold surface-sm">
                                🎉 {botWinner.player.name} got it!
                            </div>
                        </div>
                    )}
                    {earned !== null && (
                        <div className="flex h-full items-center justify-center">
                            <div className="animate-slam rounded-2xl bg-clover px-5 py-3 text-center text-ink surface [--tilt:-3deg]">
                                <div className="font-display text-3xl leading-none sm:text-4xl">
                                    You got it!
                                </div>
                                <div className="mt-1 font-mono text-lg font-bold">
                                    +{earned}
                                    {!botWinner && (
                                        <span className="ml-2 text-sm">
                                            ⚡ first!
                                        </span>
                                    )}
                                </div>
                            </div>
                        </div>
                    )}
                </div>
            </div>

            <div className="flex items-center gap-2 pt-3">
                <RoomChatMessageForm
                    value={guess}
                    onChange={setGuess}
                    onSubmit={submitGuess}
                    placeholder={
                        roundOver ? 'Next round coming up…' : 'Guess the phrase'
                    }
                    submitLabel="Guess"
                    disabled={roundOver}
                    shakeKey={shakeKey}
                />
            </div>
            <div className="flex justify-end px-1 pt-2">
                <button
                    type="button"
                    onClick={goToNextRound}
                    disabled={announcement !== null}
                    className="rounded-md text-xs font-semibold text-muted-foreground underline-offset-4 outline-none hover:text-foreground hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-40"
                >
                    Skip this one →
                </button>
            </div>

            <RoundOverlay
                contained
                announcement={announcement}
                onDone={startNextRound}
            />
            <EmojiBurstLayer bursts={bursts} />
        </div>
    );
}
