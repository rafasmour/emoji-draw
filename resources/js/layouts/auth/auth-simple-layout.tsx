import AppLogoIcon from '@/components/app-logo-icon';
import { EmojiIcon } from '@/components/emoji/emoji-icon';
import { type Tone } from '@/lib/emoji';
import { home } from '@/routes';
import { Link } from '@inertiajs/react';
import { type PropsWithChildren } from 'react';

interface AuthLayoutProps {
    name?: string;
    title?: string;
    description?: string;
    emoji?: string;
    tone?: Tone;
}

const DECORATIONS = [
    { emoji: '🎨', className: 'top-[12%] left-[10%] -rotate-12' },
    { emoji: '🦉', className: 'top-[18%] right-[12%] rotate-6' },
    { emoji: '🍕', className: 'bottom-[16%] left-[14%] rotate-12' },
    { emoji: '✨', className: 'right-[10%] bottom-[12%] -rotate-6' },
];

export default function AuthSimpleLayout({
    children,
    title,
    description,
    emoji,
    tone,
}: PropsWithChildren<AuthLayoutProps>) {
    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-background p-6 md:p-10">
            {DECORATIONS.map(({ emoji, className }) => (
                <span
                    key={emoji}
                    aria-hidden="true"
                    className={`pointer-events-none absolute hidden text-5xl emoji-cutout md:block ${className}`}
                >
                    {emoji}
                </span>
            ))}
            <div className="relative w-full max-w-sm">
                <Link
                    href={home()}
                    className="mx-auto mb-6 flex w-fit items-center gap-2 rounded-xl outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <AppLogoIcon className="size-10" />
                    <span className="font-display text-2xl leading-none">
                        Emoji Draw
                    </span>
                </Link>

                <div className="rounded-3xl bg-card p-6 surface sm:p-8">
                    <div className="mb-6 flex flex-col items-center gap-3 text-center">
                        {emoji && (
                            <EmojiIcon emoji={emoji} tone={tone} size="lg" />
                        )}
                        <div className="space-y-1.5">
                            <h1 className="font-display text-2xl leading-tight">
                                {title}
                            </h1>
                            <p className="text-sm text-muted-foreground">
                                {description}
                            </p>
                        </div>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
