import { cn } from '@/lib/utils';

interface HintTilesProps {
    words: string[][];
    size?: 'sm' | 'md' | 'lg';
    /** Stagger the flip-in of letters that are already revealed on mount. */
    stagger?: boolean;
    className?: string;
}

const TILE_SIZES = {
    sm: 'h-7 w-5 text-xs rounded-md',
    md: 'h-9 w-7 text-sm rounded-lg sm:h-10 sm:w-8 sm:text-base',
    lg: 'h-11 w-8 text-lg rounded-lg sm:h-13 sm:w-10 sm:text-xl',
};

export function HintTiles({
    words,
    size = 'md',
    stagger = false,
    className,
}: HintTilesProps) {
    const label = words
        .map((word) =>
            word.map((char) => (char === '_' ? 'blank' : char)).join(' '),
        )
        .join(', ');
    let letterIndex = 0;

    return (
        <div
            role="img"
            aria-label={label}
            className={cn(
                'flex flex-wrap items-center justify-center gap-x-4 gap-y-2 [perspective:600px]',
                className,
            )}
        >
            {words.map((word, wordIndex) => (
                <div key={wordIndex} className="flex gap-1">
                    {word.map((char, charIndex) => {
                        const index = letterIndex++;
                        const blank = char === '_';

                        return (
                            <span
                                key={`${wordIndex}-${charIndex}-${char}`}
                                className={cn(
                                    'inline-flex items-center justify-center border-2 font-mono font-bold uppercase',
                                    TILE_SIZES[size],
                                    blank
                                        ? 'border-dashed border-muted-foreground/40 bg-muted/60'
                                        : 'animate-tile-flip border-sticker bg-card shadow-[0_2px_0_0_var(--sticker-shadow)]',
                                )}
                                style={
                                    !blank && stagger
                                        ? { animationDelay: `${index * 45}ms` }
                                        : undefined
                                }
                            >
                                {blank ? '' : char}
                            </span>
                        );
                    })}
                </div>
            ))}
        </div>
    );
}
