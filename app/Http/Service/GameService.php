<?php

namespace App\Http\Service;

use App\DataObjects\RoomStatus;
use App\DataObjects\RoomUser;
use App\Events\ArtistTermAssigned;
use App\Events\ClearCanvas;
use App\Events\GameOver;
use App\Events\StartGame;
use App\Events\StartRound;
use App\Events\StopGame;
use App\Http\Contracts\ChatServiceInterface;
use App\Http\Contracts\GameServiceInterface;
use App\Jobs\HintHandler;
use App\Jobs\RoundHandler;
use App\Models\Room;
use App\Models\User;
use App\RandomTerm;
use Carbon\Carbon;
use Symfony\Component\HttpKernel\Exception\HttpException;

class GameService implements GameServiceInterface
{
    use RandomTerm;

    public function __construct(
        private ChatServiceInterface $chatService,
    ) {}

    public function start(User $user, Room $room): void
    {
        if (count($room->users) < 2) {
            throw new HttpException(403, 'Not enough users.');
        }

        if ($room->status->started) {
            throw new HttpException(403, 'Game already started.');
        }

        if ($user->id !== $room->owner) {
            throw new HttpException(403, 'Unauthorized.');
        }

        $roomSettings = $room->settings;
        $message = [
            'user_id' => $user->id,
            'user' => $user->name,
            'message' => 'started game',
        ];
        $roomChat = $room->chat ?? [];
        $roomChat[] = $message;
        $room->chat = $roomChat;
        $room->users = $room->users->map(fn (RoomUser $roomUser) => new RoomUser(
            id: $roomUser->id,
            name: $roomUser->name,
            score: 0,
            guesses: 0,
            correct_guesses: 0,
            guessed: false,
            room_token: $roomUser->room_token,
        ));

        // A round is everyone drawing once, in a shuffled order.
        $queue = $room->users->pluck('id')->unique()->shuffle()->values();
        $room->artist = $queue->shift();
        [$startsAt, $endsAt] = $this->turnClock($roomSettings->timeLimit);
        $room->status = new RoomStatus(
            started: true,
            round: 0,
            time: $endsAt,
            term: $this->randomTerm(),
            guesses: 0,
            turn: 0,
            queue: $queue->all(),
            turnInRound: 0,
            drawn: [$room->artist],
            startsAt: $startsAt,
        );
        $room->save();

        RoundHandler::dispatch(
            $room,
            $room->status->turn,
            $room->status->time,
        )->delay(Carbon::parse($room->status->time));
        broadcast(new StartGame($room));
        $this->broadcastRoundStarted($room);
        $this->dispatchFirstHint($room);
    }

    public function stop(User $user, Room $room, bool $systemStop = false): void
    {
        if (! $systemStop && $user->id !== $room->owner) {
            throw new HttpException(403, 'Unauthorized.');
        }

        $message = [
            'user_id' => $user->id,
            'user' => $user->name,
            'message' => 'stopped game',
        ];
        $roomChat = $room->chat ?? [];
        $roomChat[] = $message;
        $room->chat = $roomChat;
        $room->canvas = [];
        $room->status = new RoomStatus(
            started: false,
            round: 0,
            time: '0',
            term: '',
            guesses: 0,
        );
        $room->users = $room->users->map(fn (RoomUser $u) => new RoomUser(
            id: $u->id,
            name: $u->name,
            score: $u->score,
            guesses: 0,
            correct_guesses: 0,
            guessed: false,
            room_token: $u->room_token,
        ));
        $room->artist = null;
        $room->save();

        broadcast(new StopGame($room));
        $this->chatService->broadcastMessage($room, $message);
    }

    public function finish(Room $room): void
    {
        $lastTerm = $room->status->term;
        $room->users = $room->users->map(function (RoomUser $userStats) {
            $user = User::find($userStats->id);
            if ($user) {
                $user->guess_count = $userStats->guesses;
                if ($userStats->guesses > 0) {
                    $user->guess_accuracy = $userStats->correct_guesses / $userStats->guesses;
                }
                $user->save();
            }

            return new RoomUser(
                id: $userStats->id,
                name: $userStats->name,
                score: $userStats->score,
                guesses: 0,
                correct_guesses: 0,
                guessed: false,
                room_token: $userStats->room_token,
            );
        });

        $room->status = new RoomStatus(
            started: false,
            round: 0,
            time: '0',
            term: '',
            guesses: 0,
        );

        $message = [
            'user_id' => '1',
            'user' => 'System',
            'message' => 'Game Finished!',
        ];
        $chat = $room->chat ?? [];
        $chat[] = $message;
        $room->chat = $chat;
        $room->artist = null;
        $room->save();

        broadcast(new GameOver($room, $lastTerm));
        $this->chatService->broadcastMessage($room, $message);
    }

    public function changeRound(Room $room): void
    {
        $roomSettings = $room->settings;
        $status = $room->status;
        $previousTerm = $status->term;
        $previousArtist = $room->artist;
        $playerIds = $room->users->pluck('id')->unique()->values();

        // Next artist comes from this round's queue; an empty queue starts a new round.
        $round = $status->round;
        $turnInRound = $status->turnInRound + 1;
        $queue = collect($status->queue)->intersect($playerIds)->values();
        $drawn = $status->drawn;
        if ($queue->isEmpty()) {
            $round++;
            $turnInRound = 0;
            $drawn = [];
            $queue = $playerIds->shuffle()->values();
            // Don't let the last artist of a round open the next one too.
            if ($queue->count() > 1 && $queue->first() === $previousArtist) {
                $queue->push($queue->shift());
            }
        }
        $room->artist = $queue->shift();
        $drawn[] = $room->artist;

        [$startsAt, $endsAt] = $this->turnClock($roomSettings->timeLimit);
        $room->status = new RoomStatus(
            started: $status->started,
            round: $round,
            time: $endsAt,
            term: $this->randomTerm(),
            guesses: 0,
            turn: $status->turn + 1,
            queue: $queue->all(),
            turnInRound: $turnInRound,
            drawn: $drawn,
            startsAt: $startsAt,
        );
        $room->canvas = [];

        $room->users = $room->users->map(fn (RoomUser $usr) => new RoomUser(
            id: $usr->id,
            name: $usr->name,
            score: $usr->score,
            guesses: $usr->guesses,
            correct_guesses: $usr->correct_guesses,
            guessed: false,
            room_token: $usr->room_token,
        ));

        $message = [
            'user_id' => '1',
            'user' => 'System',
            'message' => 'Round Changed',
        ];
        $chat = $room->chat ?? [];
        $chat[] = $message;
        $room->chat = $chat;
        $room->save();

        $this->broadcastRoundStarted($room, $previousTerm);
        $this->chatService->broadcastMessage($room, $message);
        broadcast(new ClearCanvas($room));

        $this->dispatchFirstHint($room);
    }

    public function endTurnIfOver(Room $room): void
    {
        if (! $room->status->started) {
            return;
        }

        $artistPresent = $room->users->contains(fn (RoomUser $u) => $u->id === $room->artist);
        $everyoneGuessed = $room->users
            ->filter(fn (RoomUser $u) => $u->id !== $room->artist)
            ->every(fn (RoomUser $u) => $u->guessed);

        if ($artistPresent && ! $everyoneGuessed) {
            return;
        }

        RoundHandler::dispatch(
            $room,
            $room->status->turn,
            $room->status->time,
        );
    }

    /**
     * When the next turn opens (after the get-ready intro) and when it ends.
     *
     * @return array{0: string, 1: string}
     */
    private function turnClock(int $timeLimit): array
    {
        $startsAt = Carbon::now()->addSeconds((int) config('room.turn_intro_seconds'));

        return [
            $startsAt->toDateTimeString('second'),
            $startsAt->copy()->addSeconds($timeLimit)->toDateTimeString('second'),
        ];
    }

    private function dispatchFirstHint(Room $room): void
    {
        HintHandler::dispatch($room, $room->status->turn)
            ->delay(Carbon::parse($room->status->startsAt)->addSeconds(HintHandler::HINT_INTERVAL_SECONDS));
    }

    private function broadcastRoundStarted(Room $room, ?string $previousTerm = null): void
    {
        broadcast(new StartRound($room, $previousTerm));
        broadcast(new ArtistTermAssigned($room));
    }
}
