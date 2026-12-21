<?php

namespace App\Http\Service;

use App\DataObjects\RoomUser;
use App\Events\CanvasStroke;
use App\Events\CloseGuess;
use App\Events\CorrectGuess;
use App\Http\Contracts\ChatServiceInterface;
use App\Http\Contracts\GameActionServiceInterface;
use App\Http\Contracts\GameServiceInterface;
use App\Models\Room;
use App\Models\User;
use App\Support\RoomLock;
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

    /** Terms at least this long treat a one-letter typo as a near miss. */
    private const NEAR_MISS_MIN_LENGTH = 4;

    public function __construct(
        private ChatServiceInterface $chatService,
        private GameServiceInterface $gameService,
    ) {}

    public function handleStroke(User $user, Room $room, array $data): void
    {
        RoomLock::run($room, fn () => $this->addStroke($user, $room, $data));
    }

    public function handleGuess(User $user, Room $room, string $guess): void
    {
        $correct = RoomLock::run($room, fn () => $this->recordGuess($user, $room, $guess));

        if ($correct) {
            $this->gameService->endTurnIfOver($room);
        }
    }

    private function addStroke(User $user, Room $room, array $data): void
    {
        if ($room->artist !== $user->id) {
            throw new HttpException(403, 'Not artist.');
        }

        $this->ensureTurnStarted($room);

        $canvas = $room->canvas ?? [];
        $canvas[] = $data;
        $room->canvas = $canvas;
        $room->save();

        broadcast(new CanvasStroke($room, $data))->toOthers();
    }

    /**
     * @return bool whether the guess was correct
     */
    private function recordGuess(User $user, Room $room, string $guess): bool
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
        $normalizedGuess = $this->normalizeGuess($guess);
        $correct = $term !== '' && $normalizedGuess === $term;
        // A wrong guess this close would give the answer away in chat; only the guesser hears about it.
        $close = ! $correct && $this->isCloseGuess($normalizedGuess, $term);
        $guesserScore = 0;
        $artistScore = 0;
        $isFirstGuess = false;

        $userStats = $userStats->with(guesses: $userStats->guesses + 1);

        if ($correct) {
            $roundEndsAt = Carbon::parse($room->status->time);
            $timeRemaining = $roundEndsAt->gt(now()) ? min($room->settings->timeLimit, (int) now()->diffInSeconds($roundEndsAt)) : 0;
            $guessOrder = $room->status->guesses + 1;
            $isFirstGuess = $guessOrder === 1;
            $guesserScore = $this->guesserScore($timeRemaining, $room->settings->timeLimit, $guessOrder);

            // The artist earns the average of what this turn's guessers score.
            $guessersInTurn = max(1, $room->users->filter(fn (RoomUser $u) => $u->id !== $room->artist)->count());
            $artistScore = intdiv($guesserScore, $guessersInTurn);

            $secondsToGuess = $room->settings->timeLimit - $timeRemaining;
            $userStats = $userStats->with(
                score: $userStats->score + $guesserScore,
                correct_guesses: $userStats->correct_guesses + 1,
                guessed: true,
                first_guesses: $userStats->first_guesses + ($isFirstGuess ? 1 : 0),
                guess_seconds: $userStats->guess_seconds + $secondsToGuess,
            );

            $artistId = $room->artist;
            $room->users = $room->users->map(function (RoomUser $roomUser) use ($artistId, $artistScore, $isFirstGuess, $secondsToGuess, $user, $userStats) {
                if ($roomUser->id === $user->id) {
                    return $userStats;
                }

                if ($roomUser->id === $artistId) {
                    return $roomUser->with(
                        score: $roomUser->score + $artistScore,
                        first_guess_seconds: $roomUser->first_guess_seconds + ($isFirstGuess ? $secondsToGuess : 0),
                    );
                }

                return $roomUser;
            });

            $room->status = $room->status->with(guesses: $room->status->guesses + 1);

            $message = [
                'user_id' => $user->id,
                'user' => $user->name,
                'message' => 'Guessed Correctly!',
            ];
            $chat = $room->chat ?? [];
            $chat[] = $message;
            $room->chat = $chat;
            $this->chatService->broadcastMessage($room, $message);
        } elseif ($close) {
            $room->users = $room->users->map(fn (RoomUser $roomUser) => $roomUser->id === $user->id ? $userStats : $roomUser);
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
        }

        if ($close) {
            broadcast(new CloseGuess($room, $user->id, $guess));
        }

        return $correct;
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

    /**
     * Case, accents and punctuation don't matter: "Níght-Owl!" and "night owl" are the same guess.
     */
    private function normalizeGuess(string $value): string
    {
        return Str::of($value)
            ->ascii()
            ->lower()
            ->replaceMatches("/['`]/", '')
            ->replaceMatches('/[^a-z0-9]+/', ' ')
            ->squish()
            ->value();
    }

    /** One letter off a longer term, or a guess that has the whole answer in it. */
    private function isCloseGuess(string $guess, string $term): bool
    {
        if ($term === '' || $guess === '') {
            return false;
        }

        if (str_contains(" {$guess} ", " {$term} ")) {
            return true;
        }

        return strlen($term) >= self::NEAR_MISS_MIN_LENGTH && levenshtein($guess, $term) <= 1;
    }
}
