<?php

namespace App\Http\Service;

use App\DataObjects\RoomStatus;
use App\DataObjects\RoomUser;
use App\Events\CanvasStroke;
use App\Events\CorrectGuess;
use App\Http\Contracts\ChatServiceInterface;
use App\Http\Contracts\GameActionServiceInterface;
use App\Http\Contracts\GameServiceInterface;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class GameActionService implements GameActionServiceInterface
{
    private const MAX_POINTS = 500;

    private const MIN_POINTS = 50;

    private const FIRST_GUESS_BONUS = 100;

    /** Each player who guessed before you takes this much off your points... */
    private const ORDER_DECAY = 0.1;

    /** ...down to this share of them. */
    private const MIN_ORDER_FACTOR = 0.5;

    public function __construct(
        private ChatServiceInterface $chatService,
        private GameServiceInterface $gameService,
    ) {}

    public function handleStroke(User $user, Room $room, array $data): void
    {
        if ($room->artist !== $user->id) {
            throw new HttpException(403, 'Not artist.');
        }

        $this->ensureTurnStarted($room);

        $canvas = $room->canvas ?? [];
        $canvas[] = $data;
        $room->canvas = $canvas;
        $room->save();
        $room->refresh();

        broadcast(new CanvasStroke($room, $data))->toOthers();
    }

    public function handleGuess(User $user, Room $room, string $guess): void
    {
        if ($user->getKey() === $room->artist) {
            throw new HttpException(403, "Artist can't guess.");
        }

        $this->ensureTurnStarted($room);

        $userStats = $room->users->firstWhere('id', $user->id);

        if ($userStats->guessed) {
            throw new HttpException(403, 'Already guessed.');
        }

        $term = $this->normalizeGuess($room->status->term);
        $correct = $term !== '' && $this->normalizeGuess($guess) === $term;
        $guesserScore = 0;
        $artistScore = 0;
        $isFirstGuess = false;

        $userStats = new RoomUser(
            id: $userStats->id,
            name: $userStats->name,
            score: $userStats->score,
            guesses: $userStats->guesses + 1,
            correct_guesses: $userStats->correct_guesses,
            guessed: $userStats->guessed,
            room_token: $userStats->room_token,
        );

        if ($correct) {
            $roundEndsAt = Carbon::parse($room->status->time);
            $timeRemaining = $roundEndsAt->gt(now()) ? min($room->settings->timeLimit, (int) now()->diffInSeconds($roundEndsAt)) : 0;
            $guessOrder = $room->status->guesses + 1;
            $isFirstGuess = $guessOrder === 1;
            $guesserScore = $this->guesserScore($timeRemaining, $room->settings->timeLimit, $guessOrder);

            // The artist earns the average of what this turn's guessers score.
            $guessersInTurn = max(1, $room->users->filter(fn (RoomUser $u) => $u->id !== $room->artist)->count());
            $artistScore = intdiv($guesserScore, $guessersInTurn);

            $userStats = new RoomUser(
                id: $userStats->id,
                name: $userStats->name,
                score: $userStats->score + $guesserScore,
                guesses: $userStats->guesses,
                correct_guesses: $userStats->correct_guesses + 1,
                guessed: true,
                room_token: $userStats->room_token,
            );

            $artistId = $room->artist;
            $room->users = $room->users->map(function (RoomUser $roomUser) use ($artistId, $artistScore, $user, $userStats) {
                if ($roomUser->id === $user->id) {
                    return $userStats;
                }

                if ($roomUser->id === $artistId) {
                    return new RoomUser(
                        id: $roomUser->id,
                        name: $roomUser->name,
                        score: $roomUser->score + $artistScore,
                        guesses: $roomUser->guesses,
                        correct_guesses: $roomUser->correct_guesses,
                        guessed: $roomUser->guessed,
                        room_token: $roomUser->room_token,
                    );
                }

                return $roomUser;
            });

            $room->status = new RoomStatus(
                started: $room->status->started,
                round: $room->status->round,
                time: $room->status->time,
                term: $room->status->term,
                guesses: $room->status->guesses + 1,
                turn: $room->status->turn,
                queue: $room->status->queue,
                turnInRound: $room->status->turnInRound,
                drawn: $room->status->drawn,
                startsAt: $room->status->startsAt,
            );

            $message = [
                'user_id' => $user->id,
                'user' => $user->name,
                'message' => 'Guessed Correctly!',
            ];
            $chat = $room->chat ?? [];
            $chat[] = $message;
            $room->chat = $chat;
            $this->chatService->broadcastMessage($room, $message);
        } else {
            $room->users = $room->users->map(fn (RoomUser $roomUser) => $roomUser->id === $user->id ? $userStats : $roomUser);
            $message = [
                'user_id' => $user->id,
                'user' => $user->name,
                'message' => $guess,
            ];
            $chat = $room->chat ?? [];
            $chat[] = $message;
            $room->chat = $chat;
            $this->chatService->broadcastMessage($room, $message);
        }

        $room->save();

        if ($correct) {
            broadcast(new CorrectGuess($user, $room, $guesserScore, $artistScore, $isFirstGuess));
            $this->gameService->endTurnIfOver($room);
        }
    }

    /**
     * 50 to 500 points from time left, minus 10% per earlier guesser (down to half), +100 for the first guess.
     */
    private function guesserScore(int $timeRemaining, int $timeLimit, int $guessOrder): int
    {
        $timeRatio = $timeLimit > 0 ? $timeRemaining / $timeLimit : 0;
        $timePoints = self::MIN_POINTS + (self::MAX_POINTS - self::MIN_POINTS) * $timeRatio;
        $orderFactor = max(self::MIN_ORDER_FACTOR, 1 - self::ORDER_DECAY * ($guessOrder - 1));
        // round() first so float noise (269.99999…) can't cost a point.
        $points = (int) floor(round($timePoints * $orderFactor, 6));

        return $guessOrder === 1 ? $points + self::FIRST_GUESS_BONUS : $points;
    }

    /** Nobody draws or guesses during the artist's get-ready intro. */
    private function ensureTurnStarted(Room $room): void
    {
        $startsAt = $room->status->startsAt;

        if ($startsAt !== '' && now()->lt(Carbon::parse($startsAt))) {
            throw new HttpException(422, "Turn hasn't started");
        }
    }

    private function normalizeGuess(string $value): string
    {
        return Str::of($value)->squish()->lower()->value();
    }
}
