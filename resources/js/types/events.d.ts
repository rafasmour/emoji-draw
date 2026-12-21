import { User } from '@/types';

export interface RoomUserPayload {
    id: string;
    name: string;
    score: number;
    guesses: number;
    correct_guesses: number;
    guessed: boolean;
    room_token: string | null;
    avatar?: string | null;
}

export interface RoomSettingsPayload {
    difficulty: 'easy' | 'medium' | 'hard';
    public: boolean;
    cap: number;
    rounds: number;
    categories: string[];
    language: string;
    timeLimit: number;
}

export interface EventPayloads {
    ArtistTermAssigned: {
        event: 'ArtistTermAssigned';
        term: string;
        round: number;
        turn: number;
    };
    CanvasStroke: {
        stroke: { x: number; y: number; size: number; emoji: string };
    };
    ChangeOwner: {
        event: 'ChangeOwner';
        new_owner_id: string;
    };
    ChatMessage: {
        event: 'ChatMessage';
        message: { user_id: string; user: string; message: string };
    };
    ClearCanvas: Record<string, never>;
    ClearChat: {
        event: 'ClearChat';
    };
    CloseGuess: {
        event: 'CloseGuess';
        guess: string;
    };
    CorrectGuess: {
        event: 'CorrectGuess';
        user_id: string;
        artist_id: string;
        guesser_score: number;
        artist_score: number;
        is_first_guess: boolean;
        users: Array<{ id: string; score: number }>;
    };
    FinishGame: {
        message: string;
    };
    GameOver: {
        event: 'GameOver';
        users: Array<{ id: string; name: string; score: number }>;
        last_term: string | null;
    };
    Join: {
        event: 'Join';
        user: RoomUserPayload;
        /** Updated turn count of the current round; null outside a game. */
        turns_in_round: number | null;
    };
    Leave: {
        event: 'Leave';
        user_id: string;
        turns_in_round: number | null;
    };
    OwnerLeave: {
        event: 'OwnerLeave';
        user: Pick<User, 'id' | 'name' | 'email'>;
    };
    PlayerKicked: {
        event: 'PlayerKicked';
        user_id: string;
        message: string;
        turns_in_round: number | null;
    };
    PlayerUpdated: {
        event: 'PlayerUpdated';
        user_id: string;
        name: string;
        avatar: string | null;
    };
    RoomDestroyed: {
        event: 'RoomDestroyed';
    };
    RoomSettingsUpdated: {
        event: 'RoomSettingsUpdated';
        settings: RoomSettingsPayload;
    };
    StartGame: {
        event: 'StartGame';
        message: string;
        room_id: string;
    };
    RevealHint: {
        event: 'RevealHint';
        hint: string;
        round: number;
    };
    StartRound: {
        event: 'StartRound';
        artist_id: string;
        /** Seconds until the turn ends, get-ready intro included. */
        time: string;
        /** Seconds until drawing and guessing open. */
        starts_in: number;
        round: number;
        /** Game-wide turn counter, matches ArtistTermAssigned.turn. */
        turn: number;
        /** 0-based position of this turn within the round. */
        turn_in_round: number;
        turns_in_round: number;
        initial_hint: string;
        previous_term: string | null;
    };
    StopGame: {
        event: 'StopGame';
    };
    StopRound: {
        event: 'StopRound';
    };
}

export type EventName = keyof EventPayloads;
export type EventPayload<E extends EventName> = EventPayloads[E];
