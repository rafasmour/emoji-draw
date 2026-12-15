import { avatarFor } from '@/lib/emoji';
import { cn } from '@/lib/utils';
import { useState } from 'react';

interface EmojiAvatarProps {
    id: string;
    name?: string;
    /** Profile picture URL; the emoji avatar is shown when absent or broken. */
    src?: string | null;
    className?: string;
}

export function EmojiAvatar({ id, name, src, className }: EmojiAvatarProps) {
    const { emoji, color } = avatarFor(id);
    const [brokenSrc, setBrokenSrc] = useState<string | null>(null);
    const showImage = !!src && src !== brokenSrc;

    return (
        <span
            role="img"
            aria-label={name ? `${name}'s avatar` : undefined}
            aria-hidden={name ? undefined : true}
            className={cn(
                'inline-flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-full border border-border text-xl leading-none select-none',
                className,
            )}
            style={{ backgroundColor: color }}
        >
            {showImage ? (
                <img
                    src={src}
                    alt=""
                    className="size-full object-cover"
                    onError={() => setBrokenSrc(src)}
                />
            ) : (
                emoji
            )}
        </span>
    );
}
