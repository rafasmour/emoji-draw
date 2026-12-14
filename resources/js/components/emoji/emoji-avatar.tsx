import { avatarFor } from '@/lib/emoji';
import { cn } from '@/lib/utils';

interface EmojiAvatarProps {
    id: string;
    name?: string;
    className?: string;
}

export function EmojiAvatar({ id, name, className }: EmojiAvatarProps) {
    const { emoji, color } = avatarFor(id);

    return (
        <span
            role="img"
            aria-label={name ? `${name}'s avatar` : undefined}
            aria-hidden={name ? undefined : true}
            className={cn(
                'inline-flex size-10 shrink-0 items-center justify-center rounded-full border-2 border-sticker text-xl leading-none select-none',
                className,
            )}
            style={{ backgroundColor: color }}
        >
            {emoji}
        </span>
    );
}
