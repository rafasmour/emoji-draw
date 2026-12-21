import { settings as updateSettingsRoute } from '@/routes/room/update';
import { Room } from '@/types';
import { RoomSettingsPayload } from '@/types/events';
import { router } from '@inertiajs/react';
import axios from 'axios';
import { toast } from 'react-toastify';

const api = axios.create({
    withCredentials: true,
    withXSRFToken: true,
    headers: { Accept: 'application/json' },
});

const leavingRoomIds = new Set<string>();

const navigate = (url: string) => router.visit(url);

const handleError = (error: unknown) => {
    
   toast.error(error.response?.data?.message ?? 'Something went wrong.');
};

export const leaveRoom = async (
    roomId: string,
    options: { shouldRedirect?: boolean } = {},
) => {
    const { shouldRedirect = true } = options;

    if (leavingRoomIds.has(roomId)) {
        return;
    }

    leavingRoomIds.add(roomId);

    try {
        const res = await api.post(`/room/${roomId}/leave`);
        // router.visit fires Inertia's `before` event synchronously, so the
        // useRoomLeave listener still sees this leave as in flight.
        if (shouldRedirect) {
            navigate(res.data.redirect);
        }
    } catch (error) {
        handleError(error);
    } finally {
        leavingRoomIds.delete(roomId);
    }
};

export const destroyRoom = async (roomId: string) => {
    try {
        const res = await api.delete(`/room/${roomId}`);
        navigate(res.data.redirect);
    } catch (error) {
        handleError(error);
    }
};

export const startGame = async (roomId: string) => {
    try {
        const res = await api.post(`/room/${roomId}/start`);
        navigate(res.data.redirect);
    } catch (error) {
        handleError(error);
    }
};

// Everyone, the owner included, is sent to the lobby by the StopGame event.
export const stopGame = async (roomId: string) => {
    try {
        await api.post(`/room/${roomId}/stop`);
    } catch (error) {
        handleError(error);
    }
};

export const joinRoom = async (roomId: string) => {
    try {
        const res = await api.post('/room/join', { room_id: roomId });
        navigate(res.data.redirect);
    } catch (error) {
        handleError(error);
    }
};

export const updateRoomSettings = async (
    roomId: string,
    settings: Partial<RoomSettingsPayload>,
): Promise<RoomSettingsPayload | null> => {
    try {
        const res = await api.patch(updateSettingsRoute(roomId).url, settings);
        return res.data.settings;
    } catch (error) {
        handleError(error);
        return null;
    }
};

export const changeOwner = async (roomId: string, userId: string) => {
    try {
        await api.patch(`/room/${roomId}/change-owner`, { user_id: userId });
    } catch (error) {
        handleError(error);
    }
};

export const kickPlayer = async (roomId: string, userId: string) => {
    try {
        await api.post(`/room/${roomId}/kick`, { user_id: userId });
    } catch (error) {
        handleError(error);
    }
};

export const sendMessage = async (roomId: string, message: string) => {
    try {
        await api.post(`/room/${roomId}/messages`, { message });
    } catch (error) {
        handleError(error);
    }
};

export const sendGuess = async (roomId: string, guess: string) => {
    try {
        await api.post(`/room/${roomId}/guess`, { guess });
    } catch (error) {
        handleError(error);
    }
};

export const sendStroke = async (roomId: string, stroke: Room['canvas'][number]) => {
    try {
        await api.post(`/room/${roomId}/canvas`, { ...stroke });
    } catch (error) {
        handleError(error);
    }
};

export const sendRoomConnectionHeartbeat = async (
    roomId: string,
    tabId: string,
) => {
    return api.post(`/room/${roomId}/connection/heartbeat`, {
        tab_id: tabId,
    });
};
