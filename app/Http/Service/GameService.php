<?php

namespace App\Http\Service;

use App\Contracts\TermServiceInterface;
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
use App\Http\Contracts\StatsServiceInterface;
use App\Jobs\HintHandler;
use App\Jobs\RoundHandler;
use App\Models\Room;
use App\Models\User;
use App\Support\RoomLock;
use Carbon\Carbon;
use Symfony\Component\HttpKernel\Exception\HttpException;

class GameService implements GameServiceInterface
{
    public function __construct(
        private ChatServiceInterface $chatService,
        private StatsServiceInterface $statsService,
        private TermServiceInterface $termService,
    ) {}

    public function start(User $user, Room $room): void
    {
        RoomLock::run($room, fn () => $this->startGame($user, $room));
    }

    public function stop(User $user, Room $room, bool $systemStop = false): void
    {
        RoomLock::run($room, fn () => $this->stopGame($user, $room, $systemStop));
    }

    public function finish(Room $room): void
    {
        RoomLock::run($room, fn () => $this->finishGame($room));
    }

    public function changeRound(Room $room): void
    {
        RoomLock::run($room, fn () => $this->nextTurn($room));
    }

    private function startGame(User $user, Room $room): void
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
        $room->users = $room->users->map(fn (RoomUser $roomUser) => $roomUser->withoutGameCounters()->with(score: 0));

        // A round is everyone drawing once, in a shuffled order.
        $queue = $room->users->pluck('id')->unique()->shuffle()->values();
        $room->artist = $queue->shift();
        [$startsAt, $endsAt] = $this->turnClock($roomSettings->timeLimit);
        $term = $this->termService->random($roomSettings);
        $room->status = new RoomStatus(
            started: true,
            round: 0,
            time: $endsAt,
            term: $term,
            guesses: 0,
            turn: 0,
            queue: $queue->all(),
            turnInRound: 0,
            drawn: [$room->artist],
            startsAt: $startsAt,
            usedTerms: [$term],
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

    private function stopGame(User $user, Room $room, bool $systemStop): void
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
        $room->users = $room->users->map(fn (RoomUser $u) => $u->withoutGameCounters());
        $room->artist = null;
        $room->save();

        broadcast(new StopGame($room));
        $this->chatService->broadcastMessage($room, $message);
    }

    private function finishGame(Room $room): void
    {
        $lastTerm = $room->status->term;
        $this->countFinishedTurn($room);
        // Only players still seated at the end get this game added to their stats.
        $this->statsService->recordGame($room);
        $room->users = $room->users->map(fn (RoomUser $seat) => $seat->withoutGameCounters());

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

    private function nextTurn(Room $room): void
    {
        $roomSettings = $room->settings;
        $status = $room->status;
        $previousTerm = $status->term;
        $previousArtist = $room->artist;
        $playerIds = $room->users->pluck('id')->unique()->values();
        $this->countFinishedTurn($room);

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
        $term = $this->termService->random($roomSettings, $status->usedTerms);
        $room->status = $status->with(
            round: $round,
            time: $endsAt,
            term: $term,
            guesses: 0,
            turn: $status->turn + 1,
            queue: $queue->all(),
            turnInRound: $turnInRound,
            drawn: $drawn,
            startsAt: $startsAt,
            usedTerms: [...$status->usedTerms, $term],
        );
        $room->canvas = [];

        $room->users = $room->users->map(fn (RoomUser $usr) => $usr->with(guessed: false));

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
     * Credit the turn that just ended to its artist's drawing counters, if they're still here.
     */
    private function countFinishedTurn(Room $room): void
    {
        $guessed = $room->status->guesses > 0;

        $room->users = $room->users->map(fn (RoomUser $seat) => $seat->id !== $room->artist ? $seat : $seat->with(
            turns_drawn: $seat->turns_drawn + 1,
            turns_guessed: $seat->turns_guessed + ($guessed ? 1 : 0),
            turns_unguessed: $seat->turns_unguessed + ($guessed ? 0 : 1),
        ));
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
