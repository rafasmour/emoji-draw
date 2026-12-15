import { EmojiSpinner } from '@/components/emoji/emoji-icon';
import { cn } from '@/lib/utils';
import {
    EmojiPicker as Picker,
    type EmojiPickerListCategoryHeaderProps,
    type EmojiPickerListEmojiProps,
    type EmojiPickerListRowProps,
} from 'frimousse';

// Emojibase data is served from our own origin by the emojibase plugin in vite.config.ts.
const EMOJIBASE_URL = `${import.meta.env.BASE_URL.replace(/\/$/, '')}/emojibase`;

interface EmojiPickerProps {
    onSelect: (emoji: string) => void;
    className?: string;
}

export function EmojiPicker({ onSelect, className }: EmojiPickerProps) {
    return (
        <Picker.Root
            emojibaseUrl={EMOJIBASE_URL}
            columns={9}
            onEmojiSelect={({ emoji }) => onSelect(emoji)}
            className={cn('isolate flex h-[23rem] w-full flex-col', className)}
        >
            <div className="flex items-center gap-2 border-b border-border p-2">
                <div className="relative min-w-0 flex-1">
                    <span
                        aria-hidden="true"
                        className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm leading-none"
                    >
                        🔎
                    </span>
                    <Picker.Search
                        autoFocus
                        aria-label="Search emoji"
                        placeholder="Search emoji"
                        className="h-10 w-full rounded-xl border border-input bg-background pr-3 pl-9 text-sm outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                </div>
                <Picker.SkinToneSelector
                    aria-label="Change skin tone"
                    className="flex size-10 shrink-0 keycap items-center justify-center rounded-xl border border-border bg-card text-xl outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
            </div>

            <Picker.Viewport className="relative flex-1 outline-none [scrollbar-width:thin]">
                <Picker.Loading className="absolute inset-0 flex items-center justify-center gap-2 text-sm font-semibold text-muted-foreground">
                    <EmojiSpinner /> Loading emoji…
                </Picker.Loading>
                <Picker.Empty className="absolute inset-0 flex flex-col items-center justify-center gap-1 px-6 text-center text-sm font-semibold text-muted-foreground">
                    {({ search }) => (
                        <>
                            <span aria-hidden="true" className="text-3xl">
                                🙈
                            </span>
                            No emoji for “{search}”
                        </>
                    )}
                </Picker.Empty>
                <Picker.List
                    className="pb-2 select-none"
                    components={{ CategoryHeader, Row, Emoji }}
                />
            </Picker.Viewport>

            <div className="flex h-11 shrink-0 items-center gap-2 border-t border-border px-3 text-sm">
                <Picker.ActiveEmoji>
                    {({ emoji }) =>
                        emoji ? (
                            <>
                                <span
                                    aria-hidden="true"
                                    className="text-2xl leading-none"
                                >
                                    {emoji.emoji}
                                </span>
                                <span className="truncate font-semibold">
                                    {emoji.label}
                                </span>
                            </>
                        ) : (
                            <span className="text-muted-foreground">
                                👆 Pick an emoji to draw with
                            </span>
                        )
                    }
                </Picker.ActiveEmoji>
            </div>
        </Picker.Root>
    );
}

function CategoryHeader({
    category,
    ...props
}: EmojiPickerListCategoryHeaderProps) {
    return (
        <div
            {...props}
            className="bg-card/95 px-3 pt-3 pb-1.5 text-xs font-bold text-muted-foreground backdrop-blur-sm"
        >
            {category.label}
        </div>
    );
}

function Row({ children, ...props }: EmojiPickerListRowProps) {
    return (
        <div {...props} className="scroll-my-1.5 px-2">
            {children}
        </div>
    );
}

function Emoji({ emoji, ...props }: EmojiPickerListEmojiProps) {
    return (
        <button
            {...props}
            className={cn(
                'flex size-9 items-center justify-center rounded-lg text-[1.35rem] leading-none',
                // Hover and keyboard focus take the current round's hue.
                emoji.isActive &&
                    'bg-[color-mix(in_oklab,var(--round,var(--sun))_35%,transparent)]',
            )}
        >
            {emoji.emoji}
        </button>
    );
}
