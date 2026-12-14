import { EmojiIcon } from '@/components/emoji/emoji-icon';
import { type Tone } from '@/lib/emoji';

export default function Heading({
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
        <div className="mb-8 flex items-center gap-3">
            {emoji && <EmojiIcon emoji={emoji} tone={tone} size="md" />}
            <div className="space-y-0.5">
                <h2 className="font-display text-2xl leading-tight">{title}</h2>
                {description && (
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
        </div>
    );
}
