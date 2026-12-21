import { TONE_WASH, type Tone } from '@/lib/emoji';
import { cn } from '@/lib/utils';

const SIZES = {
    xs: 'size-6 rounded-md text-sm',
    sm: 'size-8 rounded-lg text-base',
    md: 'size-10 rounded-xl text-xl',
    lg: 'size-14 rounded-2xl text-3xl',
};

interface EmojiIconProps {
    emoji: string;
    tone?: Tone;
    size?: keyof typeof SIZES;
    /** Accessible name; leave out when the emoji sits next to visible text. */
    label?: string;
    className?: string;
}

/** An emoji used as an icon: the glyph on a squircle tinted to match it. */
export function EmojiIcon({
    emoji,
    tone = 'neutral',
    size = 'sm',
    label,
    className,
}: EmojiIconProps) {
    return (
        <span
            role={label ? 'img' : undefined}
            aria-label={label}
            aria-hidden={label ? undefined : true}
            className={cn(
                'inline-flex shrink-0 items-center justify-center leading-none select-none',
                SIZES[size],
                TONE_WASH[tone],
                className,
            )}
        >
            {emoji}
        </span>
    );
}

/** A bare emoji glyph in place of an icon inside buttons and links. */
export function Emoji({
    children,
    label,
    className,
}: {
    children: string;
    label?: string;
    className?: string;
}) {
    return (
        <span
            role={label ? 'img' : undefined}
            aria-label={label}
            aria-hidden={label ? undefined : true}
            className={cn(
                'inline-block shrink-0 text-[1.15em] leading-none',
                className,
            )}
        >
            {children}
        </span>
    );
}

/** Loading indicator. */
export function EmojiSpinner({ className }: { className?: string }) {
    return (
        <span
            aria-hidden="true"
            className={cn('inline-block animate-spin leading-none', className)}
        >
            🌀
        </span>
    );
}
