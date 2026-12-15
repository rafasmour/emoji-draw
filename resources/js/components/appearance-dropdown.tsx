import { Emoji } from '@/components/emoji/emoji-icon';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Appearance, useAppearance } from '@/hooks/use-appearance';
import { HTMLAttributes } from 'react';

const OPTIONS: { value: Appearance; emoji: string; label: string }[] = [
    { value: 'light', emoji: '☀️', label: 'Light' },
    { value: 'dark', emoji: '🌙', label: 'Dark' },
    { value: 'system', emoji: '💻', label: 'System' },
];

export default function AppearanceToggleDropdown({
    className = '',
    ...props
}: HTMLAttributes<HTMLDivElement>) {
    const { appearance, updateAppearance } = useAppearance();
    const current =
        OPTIONS.find((option) => option.value === appearance) ?? OPTIONS[2];

    return (
        <div className={className} {...props}>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button
                        variant="ghost"
                        size="icon"
                        className="h-9 w-9 rounded-md"
                    >
                        <Emoji>{current.emoji}</Emoji>
                        <span className="sr-only">Toggle theme</span>
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    {OPTIONS.map(({ value, emoji, label }) => (
                        <DropdownMenuItem
                            key={value}
                            onClick={() => updateAppearance(value)}
                        >
                            <span className="flex items-center gap-2">
                                <Emoji>{emoji}</Emoji>
                                {label}
                            </span>
                        </DropdownMenuItem>
                    ))}
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    );
}
