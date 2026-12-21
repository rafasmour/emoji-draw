import { CountdownRing } from '@/components/emoji/countdown-ring';
import {
    EmojiBurstLayer,
    useEmojiBursts,
} from '@/components/emoji/emoji-burst';
import { Emoji, EmojiIcon } from '@/components/emoji/emoji-icon';
import { HintTiles } from '@/components/emoji/hint-tiles';
import { toastIcon } from '@/components/emoji/toast-icon';
import { RoomCanvas } from '@/components/room/room-canvas';
import { RoomChat } from '@/components/room/room-chat';
import { RoomChatMessageForm } from '@/components/room/room-chat-message-form';
import { RoomUsers } from '@/components/room/room-users';
import {
    RoundAnnouncement,
    RoundOverlay,
} from '@/components/room/round-overlay';
import { SoundToggle } from '@/components/sound-toggle';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { useSocket } from '@/connection/echo';
import { useGameSounds } from '@/hooks/use-game-sounds';
import { useRoomConnectionLease } from '@/hooks/use-room-connection-lease';
import { useRoomLeave } from '@/hooks/use-room-leave';
import { useRoomUsers } from '@/hooks/use-room-users';
import {
    ARTIST_EMOJIS,
    TONE_FILL,
    hintWords,
    roundTone,
    termWords,
} from '@/lib/emoji';
import { cn } from '@/lib/utils';
import { leaveRoom, sendGuess, stopGame } from '@/requests/room/room';
import { rooms } from '@/routes/room/';
import { Room, SharedData } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import {
    CSSProperties,
    FormEvent,
    useCallback,
    useEffect,
    useRef,
    useState,
} from 'react';
import { ToastContainer, toast } from 'react-toastify';

// Treat the page load as the start of a turn if it is this fresh.
const FRESH_ROUND_SECONDS = 5;
const POP_LIFETIME_MS = 2400;

interface GuessPop {
    id: number;
    tone: 'me' | 'artist' | 'other';
    title: string;
    points?: number;
    first?: boolean;
}

export default function Game() {
    const props = usePage<SharedData & { room: Room; is_artist: boolean }>()
        .props;
    const room = props.room;
    const currentUserId = String(props.auth.user!.id);
    const totalRounds = room.settings.rounds;

    const [owner, setOwner] = useState<string>(room.owner);
    const [artist, setArtist] = useState<string>(room.artist);
    const [round, setRound] = useState<number>(room.status.round);
    const [turnInRound, setTurnInRound] = useState<number>(
        room.status.turn_in_round,
    );
    const [turnsInRound, setTurnsInRound] = useState<number>(
        room.status.turns_in_round,
    );
    const [endsAt, setEndsAt] = useState<number>(
        () => Date.now() + Number(room.status.time) * 1000,
    );
    // Drawing and guessing open after the artist's get-ready intro.
    const [startsAt, setStartsAt] = useState<number>(
        () => Date.now() + Number(room.status.starts_in) * 1000,
    );
    const [turnStarted, setTurnStarted] = useState<boolean>(
        () => Number(room.status.starts_in) <= 0,
    );
    const [term, setTerm] = useState<string>(room.status.term ?? '');
    const [hint, setHint] = useState<string>(room.status.hint ?? '');
    // The phrase as typed by this player once they guess it, so their tiles fill in.
    const [solvedTerm, setSolvedTerm] = useState<string>('');
    const [guessMessage, setGuessMessage] = useState<string>('');
    const [shakeKey, setShakeKey] = useState<number>(0);
    const [closeKey, setCloseKey] = useState<number>(0);
    const [pops, setPops] = useState<GuessPop[]>([]);
    const [confirmLeave, setConfirmLeave] = useState<boolean>(false);
    const [confirmStop, setConfirmStop] = useState<boolean>(false);
    const [stopping, setStopping] = useState<boolean>(false);
    const [announcement, setAnnouncement] = useState<RoundAnnouncement | null>(
        () => {
            if (
                Number(room.status.time) <
                room.settings.timeLimit - FRESH_ROUND_SECONDS
            )
                return null;
            const artistUser = room.users.find(
                (user) => user.id === room.artist,
            );
            return {
                kind: 'round',
                round: room.status.round + 1,
                totalRounds,
                turn: room.status.turn_in_round + 1,
                turnsInRound: room.status.turns_in_round,
                startsAt: Date.now() + Number(room.status.starts_in) * 1000,
                artist: artistUser
                    ? { id: artistUser.id, name: artistUser.name }
                    : null,
                isArtist: room.artist === currentUserId,
            };
        },
    );

    const currentTurn = useRef<number>(room.status.turn);
    const assignedTerm = useRef<{ turn: number; term: string } | null>(
        room.status.term === null
            ? null
            : { turn: room.status.turn, term: room.status.term },
    );
    const gameOver = useRef<boolean>(false);
    const lastGuess = useRef<string>('');
    const nextPopId = useRef<number>(0);
    const boardRef = useRef<HTMLDivElement>(null);

    const isArtist = artist === currentUserId;
    const isOwner = owner === currentUserId;
    const { users, flashes } = useRoomUsers(room.id, room.users, currentUserId);
    const { bursts, fireAt } = useEmojiBursts();
    const nameOf = (id: string) => users.find((user) => user.id === id)?.name;
    const iGuessed =
        users.find((user) => user.id === currentUserId)?.guessed ?? false;
    const lockedMessage = isArtist
        ? turnStarted
            ? "🎨 You're drawing this turn"
            : '🤫 Read your phrase, drawing starts soon'
        : !turnStarted
          ? '⏳ Get ready, guessing opens soon'
          : iGuessed
            ? '✅ You got it! Next turn soon'
            : null;

    useRoomLeave(room.id);
    useGameSounds(room.id, currentUserId, { startsAt, endsAt });
    useRoomConnectionLease(
        room.id,
        props.roomConnection.heartbeatIntervalSeconds,
    );

    const pushPop = (pop: Omit<GuessPop, 'id'>) => {
        const id = ++nextPopId.current;
        setPops((prev) => [...prev, { ...pop, id }]);
        setTimeout(
            () => setPops((prev) => prev.filter((item) => item.id !== id)),
            POP_LIFETIME_MS,
        );
    };

    useEffect(() => {
        const wait = startsAt - Date.now();
        if (wait <= 0) return;
        const timer = setTimeout(() => setTurnStarted(true), wait);
        return () => clearTimeout(timer);
    }, [startsAt]);

    const dismissAnnouncement = useCallback(() => {
        setAnnouncement(null);
        if (gameOver.current) router.visit(`/room/${room.id}/results`);
    }, [room.id]);

    useSocket(`room.${room.id}`, 'ChangeOwner', (e) =>
        setOwner(e.new_owner_id),
    );
    useSocket(`room.${room.id}`, 'StartRound', (e) => {
        currentTurn.current = e.turn;
        setRound(e.round);
        setTurnInRound(e.turn_in_round);
        setTurnsInRound(e.turns_in_round);
        setEndsAt(Date.now() + Number(e.time) * 1000);
        const turnStartsAt = Date.now() + Number(e.starts_in) * 1000;
        setStartsAt(turnStartsAt);
        setTurnStarted(Number(e.starts_in) <= 0);
        setTerm(
            assignedTerm.current?.turn === e.turn
                ? assignedTerm.current.term
                : '',
        );
        setArtist(e.artist_id);
        setHint(e.initial_hint);
        setSolvedTerm('');
        setPops([]);
        const artistName = nameOf(e.artist_id);
        setAnnouncement({
            kind: 'round',
            round: e.round + 1,
            totalRounds,
            turn: e.turn_in_round + 1,
            turnsInRound: e.turns_in_round,
            startsAt: turnStartsAt,
            artist: artistName ? { id: e.artist_id, name: artistName } : null,
            isArtist: e.artist_id === currentUserId,
            previousTerm: e.previous_term,
        });
    });
    // Joiners are queued for this round and leavers unqueued, so the turn count can change mid-round.
    useSocket(`room.${room.id}`, ['Join', 'Leave', 'PlayerKicked'], (e) => {
        if (e.turns_in_round !== null) setTurnsInRound(e.turns_in_round);
    });
    useSocket(
        `room.${room.id}.user.${currentUserId}`,
        'ArtistTermAssigned',
        (e) => {
            if (e.turn < currentTurn.current) return;
            assignedTerm.current = { turn: e.turn, term: e.term };
            setTerm(e.term);
        },
    );
    // A near miss isn't shown in chat (it would give the answer away); only we hear about it.
    useSocket(`room.${room.id}.user.${currentUserId}`, 'CloseGuess', () => {
        setShakeKey((key) => key + 1);
        setCloseKey((key) => key + 1);
    });
    useSocket(`room.${room.id}`, 'RevealHint', (e) => {
        if (!isArtist) setHint(e.hint);
    });
    // Wrong guesses come back as plain chat messages; correct ones as 'Guessed Correctly!'.
    useSocket(`room.${room.id}`, 'ChatMessage', (e) => {
        if (
            e.message.user_id === currentUserId &&
            e.message.message !== 'Guessed Correctly!' &&
            !isArtist
        ) {
            setShakeKey((key) => key + 1);
        }
    });
    useSocket(`room.${room.id}`, 'CorrectGuess', (e) => {
        const guesser = nameOf(e.user_id) ?? 'Someone';
        if (e.user_id === currentUserId) {
            setSolvedTerm(lastGuess.current.toLowerCase());
            fireAt(boardRef.current, { count: 30, spread: 280 });
            pushPop({
                tone: 'me',
                title: 'You got it!',
                points: e.guesser_score,
                first: e.is_first_guess,
            });
        } else if (isArtist) {
            fireAt(boardRef.current, {
                emojis: ARTIST_EMOJIS,
                count: 14,
                spread: 180,
            });
            pushPop({
                tone: 'artist',
                title: `${guesser} got it!`,
                points: e.artist_score,
            });
        } else {
            pushPop({
                tone: 'other',
                title: `${guesser} got it!`,
                first: e.is_first_guess,
            });
        }
    });
    useSocket(`room.${room.id}`, 'GameOver', (e) => {
        gameOver.current = true;
        setAnnouncement({ kind: 'game-over', previousTerm: e.last_term });
    });
    useSocket(`room.${room.id}`, 'StopGame', () =>
        router.visit(`/room/${room.id}`),
    );
    useSocket(`room.${room.id}`, 'RoomDestroyed', () => {
        toast.error('The room was deleted.');
        setTimeout(() => {
            window.location.href = rooms().url;
        }, 1200);
    });

    const handleStop = async () => {
        setStopping(true);
        await stopGame(room.id);
        setStopping(false);
        setConfirmStop(false);
    };

    const submitGuess = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const trimmedGuess = guessMessage.trim();
        if (trimmedGuess.length === 0) return;
        lastGuess.current = trimmedGuess;
        sendGuess(room.id, trimmedGuess);
        setGuessMessage('');
    };

    const words = isArtist
        ? termWords(term)
        : solvedTerm
          ? termWords(solvedTerm)
          : hintWords(hint);
    const artistName = nameOf(artist);
    const tone = roundTone(round + 1);
    const myPop = pops.find((pop) => pop.tone === 'me');
    const feedPops = pops.filter((pop) => pop.tone !== 'me');

    return (
        <>
            <Head title={`Round ${round + 1} · ${room.name}`} />
            <ToastContainer position="bottom-right" icon={toastIcon} />
            <main
                className="mx-auto flex min-h-dvh max-w-[1500px] flex-col gap-3 p-3 sm:gap-4 sm:p-4 xl:h-dvh xl:overflow-hidden"
                style={{ '--round': `var(--${tone})` } as CSSProperties}
            >
                <header className="flex flex-wrap items-center gap-x-3 gap-y-2 rounded-2xl bg-card px-2 py-2 surface sm:flex-nowrap sm:px-3">
                    <Button
                        variant="outline"
                        size="icon"
                        aria-label="Leave game"
                        onClick={() => setConfirmLeave(true)}
                    >
                        <Emoji>🚪</Emoji>
                    </Button>
                    {isOwner && (
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Stop game"
                            onClick={() => setConfirmStop(true)}
                        >
                            <Emoji>🛑</Emoji>
                        </Button>
                    )}
                    <div className="flex min-w-0 shrink-0 items-center gap-2.5">
                        <span
                            key={round}
                            className={cn(
                                'inline-flex h-10 min-w-10 keycap animate-pop-in items-center justify-center rounded-xl px-2 font-display text-2xl',
                                TONE_FILL[tone],
                            )}
                        >
                            {round + 1}
                        </span>
                        <div className="min-w-0">
                            <div className="max-w-40 truncate text-xs font-semibold text-muted-foreground">
                                {room.name}
                            </div>
                            <div className="text-sm font-bold">
                                Round {round + 1}/{totalRounds} · Turn{' '}
                                {turnInRound + 1}/{turnsInRound}
                            </div>
                        </div>
                    </div>
                    <div className="order-last flex w-full flex-col items-center gap-1 pb-1 sm:order-none sm:w-auto sm:flex-1 sm:pb-0">
                        <div className="font-mono text-[0.65rem] font-semibold tracking-[0.2em] text-muted-foreground uppercase">
                            {isArtist
                                ? '🤫 Your phrase · only you can see it'
                                : '🤔 Guess the phrase'}
                        </div>
                        {words.length > 0 ? (
                            <HintTiles words={words} stagger={isArtist} />
                        ) : (
                            <div className="h-10 content-center text-sm font-semibold text-muted-foreground">
                                ⏳ Next phrase coming up…
                            </div>
                        )}
                    </div>
                    <CountdownRing
                        endsAt={endsAt}
                        duration={room.settings.timeLimit}
                        className="ml-auto sm:ml-0"
                    />
                    <SoundToggle />
                </header>

                <div className="grid min-h-0 flex-1 gap-3 sm:gap-4 xl:grid-cols-[minmax(0,1fr)_22rem]">
                    <div className="flex min-h-0 flex-col gap-3 sm:gap-4">
                        <RoomCanvas
                            roomId={room.id}
                            defaultStrokes={room.canvas}
                            isArtist={isArtist}
                            locked={!turnStarted}
                            artistName={artistName}
                            boardRef={boardRef}
                            className="min-h-0 flex-1"
                        >
                            <div
                                role="status"
                                aria-live="polite"
                                className="pointer-events-none absolute inset-0 z-10"
                            >
                                {myPop && (
                                    <div className="flex h-full items-center justify-center p-4">
                                        <div
                                            key={myPop.id}
                                            className="animate-slam rounded-3xl bg-clover px-7 py-5 text-center text-ink surface [--tilt:-3deg]"
                                        >
                                            <div className="font-display text-4xl leading-none sm:text-5xl">
                                                {myPop.title}
                                            </div>
                                            <div className="mt-2 font-mono text-xl font-bold">
                                                +{myPop.points}
                                                {myPop.first && (
                                                    <span className="ml-2 text-base">
                                                        ⚡ first!
                                                    </span>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                )}
                                <div className="absolute inset-x-0 top-3 flex flex-col items-center gap-2 px-3">
                                    {feedPops.map((pop) => (
                                        <div
                                            key={pop.id}
                                            className="flex animate-pop-in items-center gap-2 rounded-full bg-card px-4 py-1.5 text-sm font-bold surface-sm"
                                        >
                                            <span aria-hidden="true">
                                                {pop.tone === 'artist'
                                                    ? '🎨'
                                                    : '🎉'}
                                            </span>
                                            <span>{pop.title}</span>
                                            {pop.tone === 'artist' &&
                                                pop.points !== undefined && (
                                                    <span className="rounded-full bg-success px-1.5 font-mono text-xs text-success-foreground">
                                                        +{pop.points} for you
                                                    </span>
                                                )}
                                            {pop.first && (
                                                <span aria-label="first correct guess">
                                                    ⚡
                                                </span>
                                            )}
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </RoomCanvas>

                        <div className="xl:hidden">
                            {lockedMessage ? (
                                <p className="flex h-11 items-center justify-center rounded-xl bg-muted px-3 text-sm font-semibold text-muted-foreground">
                                    {lockedMessage}
                                </p>
                            ) : (
                                <RoomChatMessageForm
                                    value={guessMessage}
                                    onChange={setGuessMessage}
                                    onSubmit={submitGuess}
                                    placeholder="Type your guess"
                                    submitLabel="Guess"
                                    shakeKey={shakeKey}
                                    closeKey={closeKey}
                                />
                            )}
                        </div>

                        <RoomUsers
                            compact
                            roomId={room.id}
                            users={users}
                            flashes={flashes}
                            owner={owner}
                            artist={artist}
                            currentUserId={currentUserId}
                            className="xl:hidden"
                        />
                    </div>

                    <aside className="flex min-h-0 flex-col gap-3 sm:gap-4">
                        <RoomUsers
                            roomId={room.id}
                            users={users}
                            flashes={flashes}
                            owner={owner}
                            artist={artist}
                            currentUserId={currentUserId}
                            className="hidden max-h-[45%] xl:flex"
                        />
                        <RoomChat
                            roomId={room.id}
                            defaultChat={room.chat}
                            guess
                            lockedMessage={lockedMessage}
                            shakeKey={shakeKey}
                            closeKey={closeKey}
                            currentUserId={currentUserId}
                            onSend={(text) => {
                                lastGuess.current = text;
                            }}
                            className={cn(
                                'h-80 xl:h-auto xl:min-h-0 xl:flex-1',
                                '[&>footer]:hidden xl:[&>footer]:block',
                            )}
                        />
                    </aside>
                </div>
            </main>

            <RoundOverlay
                announcement={announcement}
                onDone={dismissAnnouncement}
                phrase={isArtist ? term : undefined}
            />
            <EmojiBurstLayer bursts={bursts} />

            <Dialog open={confirmLeave} onOpenChange={setConfirmLeave}>
                <DialogContent>
                    <EmojiIcon emoji="🚪" tone="cherry" size="lg" />
                    <DialogTitle>Leave this game?</DialogTitle>
                    <DialogDescription>
                        You'll lose your points from this game and go back to
                        the room list.
                    </DialogDescription>
                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="outline">
                                <Emoji>🎮</Emoji> Keep playing
                            </Button>
                        </DialogClose>
                        <Button
                            variant="destructive"
                            onClick={() => leaveRoom(room.id)}
                        >
                            <Emoji>🚪</Emoji> Leave game
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Closes by itself if ownership moves to someone else mid-game. */}
            <Dialog open={isOwner && confirmStop} onOpenChange={setConfirmStop}>
                <DialogContent>
                    <EmojiIcon emoji="🛑" tone="cherry" size="lg" />
                    <DialogTitle>Stop this game?</DialogTitle>
                    <DialogDescription>
                        The game ends for everyone without results, and all
                        players go back to the lobby.
                    </DialogDescription>
                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="outline">
                                <Emoji>🎮</Emoji> Keep playing
                            </Button>
                        </DialogClose>
                        <Button
                            variant="destructive"
                            disabled={stopping}
                            onClick={handleStop}
                        >
                            <Emoji>🛑</Emoji>
                            {stopping ? 'Stopping…' : 'Stop game'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
