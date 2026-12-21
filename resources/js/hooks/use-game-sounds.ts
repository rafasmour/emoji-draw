import { useSocket } from '@/connection/echo';
import { useSoundPreferences } from '@/hooks/use-sound-preferences';
import { playSound } from '@/lib/sound';
import { useEffect, useState } from 'react';

const TICK_FROM_SECONDS = 10;
const URGENT_FROM_SECONDS = 3;

/**
 * Plays the game's sound effects for a room. In the lobby only joins make a
 * sound; in the game pass the current turn's `startsAt`/`endsAt` (ms epoch)
 * to also get the get-ready ticks and the last-10-seconds countdown.
 */
export function useGameSounds(
    roomId: string,
    currentUserId: string,
    turn?: { startsAt: number; endsAt: number },
) {
    // Keeps the engine's volume and mute in sync with the shared prop.
    useSoundPreferences();
    const [gameOver, setGameOver] = useState(false);

    useSocket(`room.${roomId}`, 'Join', () => playSound('join'));
    useSocket(`room.${roomId}`, 'StartRound', () => {
        setGameOver(false);
        playSound('roundStart');
    });
    useSocket(`room.${roomId}`, 'CorrectGuess', (e) => {
        if (e.user_id === currentUserId) playSound('correctMine');
        else if (e.artist_id === currentUserId) playSound('correctArtist');
        else playSound('correctOther');
    });
    useSocket(`room.${roomId}`, 'GameOver', () => {
        setGameOver(true);
        playSound('gameOver');
    });

    const startsAt = turn?.startsAt;
    const endsAt = turn?.endsAt;

    useEffect(() => {
        if (startsAt === undefined || endsAt === undefined || gameOver) return;

        const now = Date.now();
        const timers: ReturnType<typeof setTimeout>[] = [];
        const at = (time: number, play: () => void) => {
            if (time > now) timers.push(setTimeout(play, time - now));
        };

        // One tick per second of the get-ready intro, then "go".
        for (let second = 1; startsAt - second * 1000 > now; second++) {
            at(startsAt - second * 1000, () => playSound('introTick'));
        }
        at(startsAt, () => playSound('go'));

        for (let second = 1; second <= TICK_FROM_SECONDS; second++) {
            const time = endsAt - second * 1000;
            if (time <= startsAt) break;
            at(time, () =>
                playSound(
                    second <= URGENT_FROM_SECONDS ? 'tickUrgent' : 'tick',
                ),
            );
        }

        return () => timers.forEach(clearTimeout);
    }, [startsAt, endsAt, gameOver]);
}
