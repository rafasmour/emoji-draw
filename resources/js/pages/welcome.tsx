import AppLogoIcon from '@/components/app-logo-icon';
import { EmojiAvatar } from '@/components/emoji/emoji-avatar';
import { PracticeRound } from '@/components/home/practice-round';
import { Button } from '@/components/ui/button';
import { createRoom } from '@/lib/utils';
import { login, register } from '@/routes';
import { rooms } from '@/routes/room';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

const STEPS = [
    {
        emoji: '🤫',
        title: 'One player gets a secret phrase',
        body: 'Each round a new artist is picked and sees a phrase like “night owl” or “pizza party”.',
    },
    {
        emoji: '🎨',
        title: 'They build it out of emoji',
        body: 'Pick any emoji, any size, and stamp it anywhere on the board. Letters and words aren’t allowed.',
    },
    {
        emoji: '🔤',
        title: 'Letters drop in as hints',
        body: 'Every 10 seconds another letter of the phrase appears for everyone who’s still guessing.',
    },
    {
        emoji: '🏁',
        title: 'Fast guesses score big',
        body: 'Up to 500 points for a quick guess and 100 more for being first. The artist earns half of every guesser’s points.',
    },
];

export default function Welcome() {
    const { auth } = usePage<SharedData>().props;
    const user = auth.user;
    const isGuest = user?.is_guest ?? true;
    const [creating, setCreating] = useState(false);

    const startRoom = () => {
        setCreating(true);
        createRoom({ onFinish: () => setCreating(false) });
    };

    return (
        <>
            <Head title="Draw with emoji, guess with friends" />
            <div className="min-h-screen overflow-x-clip bg-background text-foreground">
                <header className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
                    <Link
                        href="/"
                        className="flex items-center gap-2 rounded-lg outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <AppLogoIcon className="size-9" />
                        <span className="font-display text-xl">Emoji Draw</span>
                    </Link>
                    <nav className="flex items-center gap-1 text-sm font-semibold sm:gap-2">
                        <Link
                            href={rooms().url}
                            className="rounded-lg px-3 py-2 outline-none hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        >
                            Rooms
                        </Link>
                        {isGuest ? (
                            <>
                                <Link
                                    href={login()}
                                    className="hidden rounded-lg px-3 py-2 outline-none hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 sm:inline-block"
                                >
                                    Log in
                                </Link>
                                <Button asChild variant="outline" size="sm">
                                    <Link href={register()}>Sign up</Link>
                                </Button>
                            </>
                        ) : (
                            user && (
                                <span className="flex items-center gap-2 rounded-full bg-card py-1 pr-3 pl-1 sticker-sm">
                                    <EmojiAvatar
                                        id={String(user.id)}
                                        className="size-7 border text-sm"
                                    />
                                    <span className="max-w-28 truncate">
                                        {user.name}
                                    </span>
                                </span>
                            )
                        )}
                    </nav>
                </header>

                <main>
                    <section className="mx-auto grid max-w-6xl items-center gap-10 px-4 pt-6 pb-16 sm:px-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-14 lg:pt-10 lg:pb-24">
                        <div className="max-w-xl">
                            <h1 className="font-display text-[3.4rem] leading-[0.95] sm:text-7xl lg:text-[5.5rem]">
                                No pencils.
                                <br />
                                Just{' '}
                                <span className="mt-2 inline-block -rotate-3 rounded-2xl bg-grin px-3 pb-1 text-ink sticker">
                                    emoji.
                                </span>
                            </h1>
                            <p className="mt-6 max-w-md text-lg leading-relaxed text-muted-foreground">
                                One player gets a secret phrase and builds it
                                out of emoji. Everyone else races to guess it.
                                The faster you guess, the more you score.
                            </p>
                            <div className="mt-8 flex flex-wrap gap-3">
                                <Button
                                    size="lg"
                                    onClick={startRoom}
                                    disabled={creating}
                                >
                                    {creating
                                        ? 'Creating room…'
                                        : 'Start a room'}
                                </Button>
                                <Button size="lg" variant="outline" asChild>
                                    <Link href={rooms().url}>Join a room</Link>
                                </Button>
                            </div>
                            {user && (
                                <p className="mt-5 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                    <EmojiAvatar
                                        id={String(user.id)}
                                        className="size-6 border text-xs"
                                    />
                                    <span>
                                        You’re playing as{' '}
                                        <span className="font-bold text-foreground">
                                            {user.name}
                                        </span>
                                        .
                                    </span>
                                    {isGuest && (
                                        <span>
                                            No sign-up needed.{' '}
                                            <Link
                                                href={register()}
                                                className="font-semibold text-foreground underline underline-offset-4"
                                            >
                                                Create an account
                                            </Link>{' '}
                                            to keep your name.
                                        </span>
                                    )}
                                </p>
                            )}
                        </div>

                        <div className="relative">
                            <span
                                aria-hidden="true"
                                className="absolute -top-6 -left-4 z-10 hidden animate-bob text-5xl emoji-cutout [--tilt:-14deg] sm:block"
                            >
                                🎨
                            </span>
                            <span
                                aria-hidden="true"
                                className="absolute -right-3 -bottom-5 z-10 hidden animate-bob text-4xl emoji-cutout [--tilt:10deg] [animation-delay:-1.4s] sm:block"
                            >
                                💬
                            </span>
                            <PracticeRound
                                player={{
                                    id: user ? String(user.id) : 'visitor',
                                    name: user?.name ?? 'You',
                                }}
                                className="mx-auto max-w-xl lg:rotate-[0.6deg]"
                            />
                            <p className="mt-4 text-center text-sm text-muted-foreground">
                                Try it: type your guess. Spaces and capitals
                                don’t matter.
                            </p>
                        </div>
                    </section>

                    <section
                        aria-labelledby="how-it-works"
                        className="border-y-2 border-sticker bg-card"
                    >
                        <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-20">
                            <h2
                                id="how-it-works"
                                className="font-display text-4xl sm:text-5xl"
                            >
                                How a round goes
                            </h2>
                            <ol className="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                {STEPS.map((step, index) => (
                                    <li
                                        key={step.title}
                                        className="relative rounded-2xl bg-background p-5 sticker odd:rotate-[-0.8deg] even:rotate-[0.8deg]"
                                    >
                                        <div className="flex items-start justify-between">
                                            <span
                                                className="text-5xl emoji-cutout"
                                                aria-hidden="true"
                                            >
                                                {step.emoji}
                                            </span>
                                            <span className="font-mono text-xs font-bold text-muted-foreground">
                                                {index + 1}/{STEPS.length}
                                            </span>
                                        </div>
                                        <h3 className="mt-4 text-lg leading-snug font-bold">
                                            {step.title}
                                        </h3>
                                        <p className="mt-2 text-sm leading-relaxed text-muted-foreground">
                                            {step.body}
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        </div>
                    </section>

                    <section className="bg-grin text-ink">
                        <div className="mx-auto flex max-w-6xl flex-col items-start gap-6 px-4 py-16 sm:px-6 md:flex-row md:items-center md:justify-between lg:py-20">
                            <div>
                                <h2 className="font-display text-4xl leading-tight sm:text-5xl">
                                    Got a few friends and five minutes?
                                </h2>
                                <p className="mt-3 max-w-lg text-lg font-medium">
                                    Start a room, send everyone the room code,
                                    and find out who speaks fluent emoji.
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={startRoom}
                                disabled={creating}
                                className="h-14 shrink-0 rounded-2xl border-2 border-ink bg-ink px-8 text-lg font-bold text-grin shadow-[4px_4px_0_0_#fff] transition-transform outline-none hover:-translate-y-0.5 focus-visible:ring-[3px] focus-visible:ring-ink/40 active:translate-x-[2px] active:translate-y-[2px] active:shadow-none disabled:opacity-60"
                            >
                                {creating ? 'Creating room…' : 'Start a room'}
                            </button>
                        </div>
                    </section>
                </main>

                <footer className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-8 text-sm text-muted-foreground sm:px-6">
                    <div className="flex items-center gap-2">
                        <AppLogoIcon className="size-6" />
                        <span className="font-display text-base text-foreground">
                            Emoji Draw
                        </span>
                    </div>
                    <nav className="flex gap-4 font-semibold">
                        <Link
                            href={rooms().url}
                            className="hover:text-foreground"
                        >
                            Rooms
                        </Link>
                        {isGuest && (
                            <Link
                                href={login()}
                                className="hover:text-foreground"
                            >
                                Log in
                            </Link>
                        )}
                    </nav>
                </footer>
            </div>
        </>
    );
}
