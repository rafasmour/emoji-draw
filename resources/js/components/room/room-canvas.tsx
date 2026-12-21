import { RoomCanvasArtistTools } from '@/components/room/room-canvas-artist-tools';
import { useSocket } from '@/connection/echo';
import { cn } from '@/lib/utils';
import { sendStroke } from '@/requests/room/room';
import { Room } from '@/types';
import { ReactNode, Ref, useEffect, useRef, useState } from 'react';

const CANVAS_LOGICAL_SIZE = 3000;
/** How long a placed emoji "stamps" in the DOM before it is painted onto the canvas. */
const STAMP_MS = 320;
const EMOJI_FONT =
    '"Apple Color Emoji", "Segoe UI Emoji", "Noto Color Emoji", sans-serif';

type Stroke = Room['canvas'][number];

interface Stamp extends Stroke {
    id: number;
}

interface RoomCanvasProps {
    roomId: string;
    defaultStrokes: Room['canvas'];
    isArtist: boolean;
    /** Ignore the artist's clicks, e.g. during the get-ready intro. */
    locked?: boolean;
    artistName?: string;
    boardRef?: Ref<HTMLDivElement>;
    className?: string;
    /** Overlays rendered on top of the board, e.g. guess celebrations. */
    children?: ReactNode;
}

const paint = (ctx: CanvasRenderingContext2D, stroke: Stroke) => {
    ctx.font = `${stroke.size}px ${EMOJI_FONT}`;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(stroke.emoji, stroke.x, stroke.y);
};

const emojiCursor = (emoji: string) =>
    `url("data:image/svg+xml,${encodeURIComponent(
        `<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32"><text x="16" y="17" font-size="24" text-anchor="middle" dominant-baseline="middle">${emoji}</text></svg>`,
    )}") 16 16, crosshair`;

export function RoomCanvas({
    roomId,
    defaultStrokes = [],
    isArtist,
    locked = false,
    artistName,
    boardRef,
    className,
    children,
}: RoomCanvasProps) {
    const canvasRef = useRef<HTMLCanvasElement>(null);
    const [size, setSize] = useState<number>(250);
    const [emoji, setEmoji] = useState<string>('😀');
    const [stamps, setStamps] = useState<Stamp[]>([]);
    const [strokeCount, setStrokeCount] = useState<number>(
        defaultStrokes.length,
    );
    const stampTimers = useRef<Set<ReturnType<typeof setTimeout>>>(new Set());
    const nextStampId = useRef(0);

    const placeStroke = (stroke: Stroke) => {
        const id = ++nextStampId.current;
        setStamps((prev) => [...prev, { ...stroke, id }]);
        setStrokeCount((count) => count + 1);

        const timer = setTimeout(() => {
            stampTimers.current.delete(timer);
            const ctx = canvasRef.current?.getContext('2d');
            if (ctx) paint(ctx, stroke);
            setStamps((prev) => prev.filter((stamp) => stamp.id !== id));
        }, STAMP_MS);
        stampTimers.current.add(timer);
    };

    const clearBoard = () => {
        stampTimers.current.forEach(clearTimeout);
        stampTimers.current.clear();
        setStamps([]);
        setStrokeCount(0);
        const canvas = canvasRef.current;
        canvas?.getContext('2d')?.clearRect(0, 0, canvas.width, canvas.height);
    };

    useSocket(`room.${roomId}`, 'CanvasStroke', (e) => {
        if (isArtist) return;
        placeStroke(e.stroke);
    });
    useSocket(`room.${roomId}`, 'ClearCanvas', clearBoard);

    useEffect(() => {
        const ctx = canvasRef.current?.getContext('2d');
        if (!ctx) return;
        ctx.clearRect(0, 0, CANVAS_LOGICAL_SIZE, CANVAS_LOGICAL_SIZE);
        defaultStrokes.forEach((stroke) => paint(ctx, stroke));
        setStrokeCount(defaultStrokes.length);
    }, [defaultStrokes]);

    useEffect(() => {
        const timers = stampTimers.current;
        return () => timers.forEach(clearTimeout);
    }, []);

    const handleClick = (event: React.MouseEvent<HTMLCanvasElement>) => {
        if (!isArtist || locked) return;
        const canvas = canvasRef.current;
        const rect = canvas?.getBoundingClientRect();
        if (!rect || !canvas) return;

        const stroke = {
            x: Math.round(
                (event.clientX - rect.left) * (canvas.width / rect.width),
            ),
            y: Math.round(
                (event.clientY - rect.top) * (canvas.height / rect.height),
            ),
            emoji,
            size,
        };
        placeStroke(stroke);
        sendStroke(roomId, stroke);
    };

    return (
        <section
            aria-label="Drawing board"
            className={cn('flex min-h-0 flex-col gap-3', className)}
        >
            {isArtist && (
                <RoomCanvasArtistTools
                    emoji={emoji}
                    size={size}
                    onEmojiChange={setEmoji}
                    onSizeChange={setSize}
                />
            )}
            <div className="flex min-h-0 flex-1 items-center justify-center xl:[container-type:size]">
                <div
                    ref={boardRef}
                    className="[container-type:inline-size] relative aspect-square w-full overflow-hidden rounded-3xl paper-dots surface outline-4 outline-[var(--round,var(--border))] transition-[outline-color] duration-500 xl:h-[min(100cqw,100cqh)] xl:w-[min(100cqw,100cqh)]"
                >
                    <canvas
                        ref={canvasRef}
                        width={CANVAS_LOGICAL_SIZE}
                        height={CANVAS_LOGICAL_SIZE}
                        aria-label={
                            isArtist
                                ? 'Drawing board. Click to place your emoji.'
                                : `${artistName ?? 'The artist'}'s drawing`
                        }
                        className="absolute inset-0 size-full touch-manipulation"
                        style={
                            isArtist
                                ? { cursor: emojiCursor(emoji) }
                                : undefined
                        }
                        onClick={handleClick}
                    />

                    {stamps.map((stamp) => (
                        <span
                            key={stamp.id}
                            aria-hidden="true"
                            className="pointer-events-none absolute -translate-x-1/2 -translate-y-1/2 leading-none"
                            style={{
                                left: `${(stamp.x / CANVAS_LOGICAL_SIZE) * 100}%`,
                                top: `${(stamp.y / CANVAS_LOGICAL_SIZE) * 100}%`,
                                fontSize: `${(stamp.size / CANVAS_LOGICAL_SIZE) * 100}cqw`,
                                fontFamily: EMOJI_FONT,
                            }}
                        >
                            <span className="block animate-pop-in">
                                {stamp.emoji}
                            </span>
                            <span className="absolute top-1/2 left-1/2 size-[1.6em] animate-ripple rounded-full border-[0.06em] border-sun" />
                        </span>
                    ))}

                    {strokeCount === 0 && (
                        <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center gap-3 p-6 text-center">
                            <span
                                className="animate-bob text-5xl emoji-cutout sm:text-6xl"
                                aria-hidden="true"
                            >
                                {isArtist ? emoji : '🎨'}
                            </span>
                            <p className="max-w-64 font-semibold text-muted-foreground">
                                {isArtist
                                    ? 'Tap anywhere on the board to place your emoji.'
                                    : `Waiting for ${artistName ?? 'the artist'} to place the first emoji…`}
                            </p>
                        </div>
                    )}

                    {children}
                </div>
            </div>
        </section>
    );
}
