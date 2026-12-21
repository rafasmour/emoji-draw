import { Emoji } from '@/components/emoji/emoji-icon';
import { Appearance, useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';
import { HTMLAttributes } from 'react';

export default function AppearanceToggleTab({
    className = '',
    ...props
}: HTMLAttributes<HTMLDivElement>) {
    const { appearance, updateAppearance } = useAppearance();

    const tabs: { value: Appearance; emoji: string; label: string }[] = [
        { value: 'light', emoji: '☀️', label: 'Light' },
        { value: 'dark', emoji: '🌙', label: 'Dark' },
        { value: 'system', emoji: '💻', label: 'System' },
    ];

    return (
        <div
            role="radiogroup"
            aria-label="Theme"
            className={cn(
                'inline-flex gap-1 rounded-xl bg-muted p-1',
                className,
            )}
            {...props}
        >
            {tabs.map(({ value, emoji, label }) => (
                <button
                    key={value}
                    type="button"
                    role="radio"
                    aria-checked={appearance === value}
                    onClick={() => updateAppearance(value)}
                    className={cn(
                        'flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-sm font-semibold transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                        appearance === value
                            ? 'bg-card text-foreground surface-sm'
                            : 'text-muted-foreground hover:bg-card/60 hover:text-foreground',
                    )}
                >
                    <Emoji>{emoji}</Emoji>
                    <span>{label}</span>
                </button>
            ))}
        </div>
    );
}
