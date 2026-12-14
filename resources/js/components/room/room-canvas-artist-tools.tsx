import { Button } from '@/components/ui/button';
import { useIsMobile } from '@/hooks/use-mobile';
import { cn } from '@/lib/utils';
import data from '@emoji-mart/data';
import EmojiPicker from '@emoji-mart/react';
import { useEffect, useRef, useState } from 'react';

interface RoomCanvasArtistToolsProps {
    emoji: string;
    size: number;
    onEmojiChange: (emoji: string) => void;
    onSizeChange: (size: number) => void;
}

const STARTER_EMOJIS = ['😀', '❤️', '⭐', '🔥', '🌳', '🏠', '🐶', '💧'];
const MAX_RECENT = 8;
const SIZE_PRESETS = [
    { label: 'S', value: 120 },
    { label: 'M', value: 250 },
    { label: 'L', value: 450 },
    { label: 'XL', value: 750 },
];

export function RoomCanvasArtistTools({
    emoji,
    size,
    onEmojiChange,
    onSizeChange,
}: RoomCanvasArtistToolsProps) {
    const [isEmojiPickerOpen, setIsEmojiPickerOpen] = useState<boolean>(false);
    const [recent, setRecent] = useState<string[]>(STARTER_EMOJIS);
    const isMobile = useIsMobile();
    const mobileEmojiInputRef = useRef<HTMLInputElement>(null);
    const pickerRef = useRef<HTMLDivElement>(null);

    const chooseEmoji = (next: string) => {
        onEmojiChange(next);
        setRecent((prev) =>
            [next, ...prev.filter((item) => item !== next)].slice(
                0,
                MAX_RECENT,
            ),
        );
    };

    useEffect(() => {
        if (!isEmojiPickerOpen) return;

        const onPointerDown = (event: PointerEvent) => {
            if (!pickerRef.current?.contains(event.target as Node)) {
                setIsEmojiPickerOpen(false);
            }
        };
        const onKey = (event: KeyboardEvent) => {
            if (event.key === 'Escape') setIsEmojiPickerOpen(false);
        };
        document.addEventListener('pointerdown', onPointerDown);
        document.addEventListener('keydown', onKey);
        return () => {
            document.removeEventListener('pointerdown', onPointerDown);
            document.removeEventListener('keydown', onKey);
        };
    }, [isEmojiPickerOpen]);

    return (
        <div className="flex flex-wrap items-center gap-x-4 gap-y-3 rounded-2xl bg-card p-3 surface">
            <div ref={pickerRef} className="relative">
                <Button
                    type="button"
                    variant="outline"
                    className="size-14 rounded-xl bg-accent p-0 text-3xl"
                    aria-label={`Choose drawing emoji. Current emoji: ${emoji}`}
                    aria-expanded={!isMobile && isEmojiPickerOpen}
                    onClick={() => {
                        if (isMobile) {
                            mobileEmojiInputRef.current?.focus();
                            mobileEmojiInputRef.current?.click();
                            return;
                        }

                        setIsEmojiPickerOpen((isOpen) => !isOpen);
                    }}
                >
                    <span key={emoji} className="animate-pop-in">
                        {emoji}
                    </span>
                </Button>
                <input
                    ref={mobileEmojiInputRef}
                    type="text"
                    inputMode="text"
                    autoCapitalize="off"
                    autoCorrect="off"
                    spellCheck={false}
                    enterKeyHint="done"
                    maxLength={8}
                    className="pointer-events-none absolute opacity-0"
                    aria-hidden="true"
                    tabIndex={-1}
                    onChange={(event) => {
                        const nextEmoji = event.target.value.trim();

                        if (nextEmoji.length > 0) {
                            chooseEmoji(nextEmoji);
                            event.target.value = '';
                            event.target.blur();
                        }
                    }}
                />
                {!isMobile && isEmojiPickerOpen ? (
                    <div className="absolute top-full left-0 z-[80] mt-3 w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-2xl bg-background p-1 surface">
                        <EmojiPicker
                            data={data}
                            type="native"
                            width="100%"
                            onEmojiSelect={(selected: { native: string }) => {
                                chooseEmoji(selected.native);
                                setIsEmojiPickerOpen(false);
                            }}
                        />
                    </div>
                ) : null}
            </div>

            <div className="min-w-0 flex-1">
                <div className="mb-1 font-mono text-[0.65rem] font-semibold tracking-[0.2em] text-muted-foreground uppercase">
                    {isMobile
                        ? '👆 Tap the big emoji to pick any'
                        : '🕘 Recent'}
                </div>
                <div className="flex gap-1 overflow-x-auto pb-1">
                    {recent.map((item) => (
                        <button
                            key={item}
                            type="button"
                            onClick={() => chooseEmoji(item)}
                            aria-label={`Draw with ${item}`}
                            aria-pressed={item === emoji}
                            className={cn(
                                'flex size-9 shrink-0 items-center justify-center rounded-lg text-xl transition-transform outline-none hover:-translate-y-0.5 focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                item === emoji
                                    ? 'keycap bg-[var(--round,var(--sun))]'
                                    : 'hover:bg-muted',
                            )}
                        >
                            {item}
                        </button>
                    ))}
                </div>
            </div>

            <div className="flex w-full items-center gap-3 sm:w-auto">
                <div
                    role="radiogroup"
                    aria-label="Emoji size"
                    className="flex rounded-xl border border-border bg-muted p-0.5"
                >
                    {SIZE_PRESETS.map((preset) => (
                        <button
                            key={preset.label}
                            type="button"
                            role="radio"
                            aria-checked={size === preset.value}
                            onClick={() => onSizeChange(preset.value)}
                            className={cn(
                                'h-8 min-w-9 rounded-lg px-2 font-mono text-xs font-bold outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                size === preset.value
                                    ? 'bg-card shadow-[inset_0_-2px_0_0_var(--key-edge)]'
                                    : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {preset.label}
                        </button>
                    ))}
                </div>
                <input
                    aria-label="Fine-tune emoji size"
                    type="range"
                    min={50}
                    max={1000}
                    step={10}
                    value={size}
                    onChange={(event) =>
                        onSizeChange(Number(event.target.value))
                    }
                    className="h-8 w-full min-w-24 flex-1 touch-manipulation accent-[var(--round,var(--sun))] sm:w-28"
                />
            </div>
        </div>
    );
}
