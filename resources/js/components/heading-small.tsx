import { EmojiIcon } from '@/components/emoji/emoji-icon';
import { type Tone } from '@/lib/emoji';

export default function HeadingSmall({
    title,
    description,
    emoji,
    tone,
}: {
    title: string;
    description?: string;
    emoji?: string;
    tone?: Tone;
}) {
    return (
        <header className="flex items-start gap-3">
            {emoji && <EmojiIcon emoji={emoji} tone={tone} />}
            <div>
                <h3 className="mb-0.5 text-base font-bold">{title}</h3>
                {description && (
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
        </header>
    );
}
