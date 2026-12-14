import { EmojiAvatar } from '@/components/emoji/emoji-avatar';
import { HintTiles } from '@/components/emoji/hint-tiles';
import { termWords } from '@/lib/emoji';
import { cn } from '@/lib/utils';
import { useEffect, useState } from 'react';

export type RoundAnnouncement =
    | {
          kind: 'round';
          round: number;
          totalRounds: number;
          artist: { id: string; name: string } | null;
          isArtist: boolean;
          previousTerm?: string | null;
      }
    | {
          kind: 'game-over';
          previousTerm?: string | null;
      };

interface RoundOverlayProps {
    announcement: RoundAnnouncement | null;
    onDone: () => void;
    /** Fill the nearest positioned parent instead of the whole viewport. */
    contained?: boolean;
}

const durationFor = (announcement: RoundAnnouncement) =>
    announcement.previousTerm ? 3600 : 2600;

export function RoundOverlay({
    announcement,
    onDone,
    contained = false,
}: RoundOverlayProps) {
    const [draining, setDraining] = useState(false);

    useEffect(() => {
        if (!announcement) {
            setDraining(false);
            return;
        }

        const frame = requestAnimationFrame(() => setDraining(true));
        const timer = setTimeout(onDone, durationFor(announcement));
        const onKey = (event: KeyboardEvent) => {
            if (event.key === 'Escape') onDone();
        };
        window.addEventListener('keydown', onKey);

        return () => {
            cancelAnimationFrame(frame);
            clearTimeout(timer);
            window.removeEventListener('keydown', onKey);
        };
    }, [announcement, onDone]);

    if (!announcement) return null;

    const finalRound =
        announcement.kind === 'round' &&
        announcement.round === announcement.totalRounds &&
        announcement.totalRounds > 1;

    return (
        <div
            role="status"
            aria-live={contained ? 'polite' : 'assertive'}
            onClick={onDone}
            className={cn(
                'z-[70] flex items-center justify-center bg-ink/55 p-4 backdrop-blur-[3px] duration-200 animate-in fade-in',
                contained
                    ? 'absolute inset-0 rounded-[inherit]'
                    : 'fixed inset-0',
            )}
        >
            <div
                className={cn(
                    'relative w-full animate-slam overflow-hidden rounded-3xl bg-card text-center sticker [--tilt:-1.5deg]',
                    contained ? 'max-w-xs p-5' : 'max-w-md p-7 sm:p-9',
                )}
            >
                {announcement.previousTerm && (
                    <div className="mb-5 border-b-2 border-dashed border-border pb-5">
                        <div className="mb-3 font-mono text-[0.65rem] font-semibold tracking-[0.2em] text-muted-foreground uppercase">
                            The phrase was
                        </div>
                        <HintTiles
                            words={termWords(announcement.previousTerm)}
                            size={contained ? 'sm' : 'md'}
                            stagger
                        />
                    </div>
                )}

                {announcement.kind === 'round' ? (
                    <>
                        <div className="flex items-center justify-center gap-3">
                            <span className="font-mono text-xs font-semibold tracking-[0.25em] text-muted-foreground uppercase">
                                Round
                            </span>
                            <span
                                className={cn(
                                    'inline-flex rotate-[-6deg] items-center justify-center rounded-full bg-grin font-display text-ink sticker',
                                    contained
                                        ? 'size-16 text-4xl'
                                        : 'size-24 text-6xl',
                                )}
                            >
                                {announcement.round}
                            </span>
                            <span className="font-mono text-xs font-semibold tracking-[0.25em] text-muted-foreground uppercase">
                                of {announcement.totalRounds}
                            </span>
                        </div>
                        {finalRound && (
                            <div className="mt-4 inline-block rotate-2 rounded-full bg-heart px-3 py-1 text-sm font-bold text-white sticker-sm">
                                Final round!
                            </div>
                        )}
                        <div
                            className={cn(
                                'mt-5 flex items-center justify-center gap-3 font-semibold',
                                contained ? 'text-base' : 'text-lg',
                            )}
                        >
                            {announcement.isArtist ? (
                                <>
                                    <span className="text-3xl emoji-cutout">
                                        🎨
                                    </span>
                                    <span>Your turn to draw!</span>
                                </>
                            ) : announcement.artist ? (
                                <>
                                    <EmojiAvatar
                                        id={announcement.artist.id}
                                        className="size-9 text-lg"
                                    />
                                    <span>
                                        <span className="font-bold">
                                            {announcement.artist.name}
                                        </span>{' '}
                                        is drawing
                                    </span>
                                </>
                            ) : (
                                <span>Get ready to guess</span>
                            )}
                        </div>
                    </>
                ) : (
                    <>
                        <div className="font-display text-5xl leading-none sm:text-6xl">
                            Game over!
                        </div>
                        <div className="mt-4 font-semibold text-muted-foreground">
                            Adding up the points…
                        </div>
                    </>
                )}

                <div
                    aria-hidden="true"
                    className="absolute inset-x-0 bottom-0 h-1.5 origin-left bg-grin ease-linear"
                    style={{
                        transform: draining ? 'scaleX(0)' : 'scaleX(1)',
                        transitionProperty: 'transform',
                        transitionDuration: `${durationFor(announcement)}ms`,
                    }}
                />
            </div>
        </div>
    );
}
