import { leaveRoom } from '@/requests/room/room';
import { router } from '@inertiajs/react';
import { useEffect } from 'react';

const isRoomRoute = (pathname: string, roomId: string): boolean =>
    pathname.startsWith(`/room/${roomId}`);

/**
 * Leave the room when an Inertia visit navigates away from it. Refreshes, tab
 * switches and closed tabs are left to the connection lease: a tab that stops
 * sending heartbeats is pruned by `rooms:prune-disconnected`.
 */
export function useRoomLeave(roomId: string): void {
    useEffect(() => {
        return router.on('before', (event) => {
            const nextPath = event.detail.visit.url.pathname;
            if (!isRoomRoute(nextPath, roomId)) {
                leaveRoom(roomId, { shouldRedirect: false });
            }
        });
    }, [roomId]);
}
