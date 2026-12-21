import { useSocket } from '@/connection/echo';
import { Room } from '@/types';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'react-toastify';

const SCORE_FLASH_MS = 1800;

/**
 * Live player list for a room: joins, leaves, kicks, score updates and
 * per-round "guessed" flags. `flashes` holds the points a player just earned.
 */
export function useRoomUsers(
    roomId: string,
    defaultUsers: Room['users'],
    currentUserId: string,
) {
    const [users, setUsers] = useState<Room['users']>(defaultUsers);
    const [flashes, setFlashes] = useState<Record<string, number>>({});
    const flashTimers = useRef<Record<string, ReturnType<typeof setTimeout>>>(
        {},
    );

    const flash = (userId: string, points: number) => {
        if (points <= 0) return;
        clearTimeout(flashTimers.current[userId]);
        setFlashes((prev) => ({ ...prev, [userId]: points }));
        flashTimers.current[userId] = setTimeout(() => {
            setFlashes((prev) => {
                const next = { ...prev };
                delete next[userId];
                return next;
            });
        }, SCORE_FLASH_MS);
    };

    useSocket(`room.${roomId}`, 'Join', (e) => {
        setUsers((prev) =>
            prev.some((user) => user.id === e.user.id)
                ? prev
                : [...prev, e.user],
        );
    });
    useSocket(`room.${roomId}`, 'Leave', (e) => {
        setUsers((prev) => prev.filter((user) => user.id !== e.user_id));
    });
    useSocket(`room.${roomId}`, 'PlayerKicked', (e) => {
        if (e.user_id === currentUserId) {
            toast.error(e.message ?? 'You were kicked from the room.');
            window.location.reload();
        }
        setUsers((prev) => prev.filter((user) => user.id !== e.user_id));
    });
    useSocket(`room.${roomId}`, 'PlayerUpdated', (e) => {
        setUsers((prev) =>
            prev.map((user) =>
                user.id === e.user_id
                    ? { ...user, name: e.name, avatar: e.avatar }
                    : user,
            ),
        );
    });
    useSocket(`room.${roomId}`, 'CorrectGuess', (e) => {
        setUsers((prev) =>
            prev.map((user) => {
                const updated = e.users.find((u) => u.id === user.id);
                const next = updated ? { ...user, score: updated.score } : user;
                return user.id === e.user_id
                    ? {
                          ...next,
                          guessed: true,
                          correct_guesses: (user.correct_guesses ?? 0) + 1,
                      }
                    : next;
            }),
        );
        flash(e.user_id, e.guesser_score);
        flash(e.artist_id, e.artist_score);
    });
    useSocket(`room.${roomId}`, 'StartRound', () => {
        setUsers((prev) => prev.map((user) => ({ ...user, guessed: false })));
    });

    useEffect(() => {
        setUsers(defaultUsers);
    }, [defaultUsers]);

    useEffect(() => {
        const timers = flashTimers.current;
        return () => Object.values(timers).forEach(clearTimeout);
    }, []);

    return { users, flashes };
}
