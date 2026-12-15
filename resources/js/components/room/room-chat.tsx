import { EmojiAvatar } from '@/components/emoji/emoji-avatar';
import { EmojiIcon } from '@/components/emoji/emoji-icon';
import { RoomChatMessageForm } from '@/components/room/room-chat-message-form';
import { useSocket } from '@/connection/echo';
import { cn } from '@/lib/utils';
import { sendGuess, sendMessage } from '@/requests/room/room';
import { Room } from '@/types';
import { FormEvent, useEffect, useRef, useState } from 'react';

interface RoomChatProps {
    roomId: string;
    defaultChat: Room['chat'];
    className?: string;
    guess?: boolean;
    showForm?: boolean;
    /** Shown instead of the form when the player can't send right now. */
    lockedMessage?: string | null;
    shakeKey?: number;
    /** Bumped after a near-miss guess to flash "so close!". */
    closeKey?: number;
    currentUserId?: string;
    onSend?: (message: string) => void;
}

type ChatEntry = Room['chat'][number];

const CORRECT_GUESS_MESSAGE = 'Guessed Correctly!';

// The server posts room events into chat as plain messages; show the known
// ones as compact event lines instead of chat bubbles.
const EVENT_LINES: Record<string, (user: string) => string> = {
    'Round Changed': () => '🎬 New round',
    'Game Finished!': () => '🏁 Game finished',
    'Joined the Room!': (user) => `👋 ${user} joined`,
    'Left the Room!': (user) => `🚪 ${user} left`,
    'started game': (user) => `🚀 ${user} started the game`,
    'stopped game': (user) => `🛑 ${user} stopped the game`,
    'updated settings': (user) => `⚙️ ${user} updated the settings`,
};

const eventLine = (entry: ChatEntry): string | null => {
    const line = EVENT_LINES[entry.message];
    if (line) return line(entry.user);
    if (entry.message.startsWith('Changed Owner to ')) {
        return `👑 ${entry.message.slice('Changed Owner to '.length)} is the new owner`;
    }
    if (entry.message.startsWith('Owner left the new owner is ')) {
        return `👑 ${entry.message.slice('Owner left the new owner is '.length)} is the new owner`;
    }
    if (entry.message.startsWith(`${entry.user} kicked `)) {
        return `🥾 ${entry.message.replace(/!$/, '')}`;
    }
    return null;
};

export function RoomChat({
    roomId,
    defaultChat,
    className,
    guess = false,
    showForm = true,
    lockedMessage = null,
    shakeKey,
    closeKey,
    currentUserId,
    onSend,
}: RoomChatProps) {
    const [chat, setChat] = useState<Room['chat']>(defaultChat ?? []);
    const [message, setMessage] = useState<string>('');
    const messageListRef = useRef<HTMLDivElement>(null);

    useSocket(`room.${roomId}`, 'ChatMessage', (e) =>
        setChat((prev) => [...prev, e.message]),
    );
    useSocket(`room.${roomId}`, 'ClearChat', () => setChat([]));

    useEffect(() => {
        const node = messageListRef.current;
        if (!node) return;
        node.scrollTo({ top: node.scrollHeight, behavior: 'smooth' });
    }, [chat]);

    const submitMessage = (event?: FormEvent<HTMLFormElement>) => {
        event?.preventDefault();

        const trimmedMessage = message.trim();

        if (trimmedMessage.length === 0) {
            return;
        }

        if (guess) {
            sendGuess(roomId, trimmedMessage);
        } else {
            sendMessage(roomId, trimmedMessage);
        }

        onSend?.(trimmedMessage);
        setMessage('');
    };

    return (
        <section
            aria-label={guess ? 'Guesses' : 'Chat'}
            className={cn(
                'flex min-h-0 flex-col overflow-hidden rounded-2xl bg-card surface',
                className,
            )}
        >
            <header className="flex items-center justify-between gap-2 border-b border-border px-4 py-3">
                <h2 className="flex items-center gap-2 font-bold">
                    <EmojiIcon
                        emoji={guess ? '💭' : '💬'}
                        tone="grape"
                        size="xs"
                    />
                    {guess ? 'Guesses' : 'Chat'}
                </h2>
                <span className="font-mono text-[0.65rem] font-semibold tracking-[0.2em] text-muted-foreground uppercase">
                    {guess ? 'Live' : 'Room chat'}
                </span>
            </header>
            <div
                ref={messageListRef}
                aria-live="polite"
                className="flex min-h-40 flex-1 flex-col gap-2 overflow-y-auto bg-background/60 p-3"
            >
                {chat.length > 0 ? (
                    chat.map((entry, index) => {
                        const event = eventLine(entry);
                        if (event) {
                            return (
                                <div
                                    key={index}
                                    className="my-0.5 self-center rounded-full bg-muted px-3 py-1 text-center text-xs font-semibold text-muted-foreground"
                                >
                                    {event}
                                </div>
                            );
                        }

                        if (entry.message === CORRECT_GUESS_MESSAGE) {
                            return (
                                <div
                                    key={index}
                                    className="flex animate-pop-in items-center gap-2 self-start rounded-xl border border-success bg-success/15 px-3 py-1.5 text-sm font-semibold"
                                >
                                    <span aria-hidden="true">✅</span>
                                    <span>
                                        <span className="font-bold">
                                            {entry.user}
                                        </span>{' '}
                                        guessed it!
                                    </span>
                                </div>
                            );
                        }

                        const mine = entry.user_id === currentUserId;

                        return (
                            <div
                                key={index}
                                className="flex items-start gap-2 duration-200 animate-in fade-in slide-in-from-bottom-1"
                            >
                                <EmojiAvatar
                                    id={entry.user_id}
                                    className="size-7 border text-sm"
                                />
                                <div
                                    className={cn(
                                        'min-w-0 rounded-xl rounded-tl-sm border px-3 py-1.5 text-sm break-words',
                                        mine
                                            ? 'border-sun/70 bg-accent'
                                            : 'border-border bg-card',
                                    )}
                                >
                                    <span className="mr-1.5 font-bold">
                                        {entry.user}
                                    </span>
                                    <span>{entry.message}</span>
                                </div>
                            </div>
                        );
                    })
                ) : (
                    <div className="flex flex-1 flex-col items-center justify-center gap-2 py-6 text-center text-sm text-muted-foreground">
                        <span
                            className="animate-bob text-3xl"
                            aria-hidden="true"
                        >
                            {guess ? '🤔' : '💬'}
                        </span>
                        {guess
                            ? 'No guesses yet. Be the first to try!'
                            : 'Say hi while you wait.'}
                    </div>
                )}
            </div>
            {showForm && (
                <footer className="border-t border-border bg-card p-3">
                    {lockedMessage ? (
                        <p className="flex h-11 items-center justify-center rounded-xl bg-muted px-3 text-center text-sm font-semibold text-muted-foreground">
                            {lockedMessage}
                        </p>
                    ) : (
                        <RoomChatMessageForm
                            value={message}
                            onChange={setMessage}
                            onSubmit={submitMessage}
                            placeholder={
                                guess ? 'Type your guess' : 'Write a message'
                            }
                            submitLabel={guess ? 'Guess' : 'Send'}
                            shakeKey={shakeKey}
                            closeKey={closeKey}
                        />
                    )}
                </footer>
            )}
        </section>
    );
}
