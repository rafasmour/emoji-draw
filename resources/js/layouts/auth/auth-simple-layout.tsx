import AppLogoIcon from '@/components/app-logo-icon';
import { home } from '@/routes';
import { Link } from '@inertiajs/react';
import { type PropsWithChildren } from 'react';

interface AuthLayoutProps {
    name?: string;
    title?: string;
    description?: string;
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
}: PropsWithChildren<AuthLayoutProps>) {
    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center gap-6 overflow-hidden bg-background p-6 md:p-10">
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 paper-dots [mask-image:radial-gradient(ellipse_at_center,black_20%,transparent_70%)] opacity-70"
            />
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
                <div className="flex flex-col gap-8">
                    <div className="flex flex-col items-center gap-4">
                        <Link
                            href={home()}
                            className="flex flex-col items-center gap-2 rounded-xl font-medium outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        >
                            <AppLogoIcon className="size-14" />
                            <span className="font-display text-2xl leading-none">
                                Emoji Draw
                            </span>
                        </Link>

                        <div className="space-y-2 text-center">
                            <h1 className="text-xl font-bold">{title}</h1>
                            <p className="text-center text-sm text-muted-foreground">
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
