<?php

namespace Tests\Unit;

use App\DataObjects\RoomStatus;
use App\DataObjects\RoomUser;
use Error;
use PHPUnit\Framework\TestCase;

class DataObjectWitherTest extends TestCase
{
    public function test_room_user_with_keeps_the_fields_it_is_not_given(): void
    {
        $user = new RoomUser(
            id: 'u1',
            name: 'Ana',
            score: 120,
            guesses: 4,
            correct_guesses: 2,
            guessed: false,
            room_token: 'token',
        );

        $updated = $user->with(score: 170, guessed: true);

        $this->assertNotSame($user, $updated);
        $this->assertSame(170, $updated->score);
        $this->assertTrue($updated->guessed);
        $this->assertSame('u1', $updated->id);
        $this->assertSame('Ana', $updated->name);
        $this->assertSame(4, $updated->guesses);
        $this->assertSame(2, $updated->correct_guesses);
        $this->assertSame('token', $updated->room_token);
        // The original is untouched.
        $this->assertSame(120, $user->score);
        $this->assertFalse($user->guessed);
    }

    public function test_room_status_with_keeps_the_fields_it_is_not_given(): void
    {
        $status = new RoomStatus(
            started: true,
            round: 1,
            time: '2026-01-01 00:01:05',
            term: 'apple',
            guesses: 2,
            turn: 4,
            queue: ['u2', 'u3'],
            turnInRound: 1,
            startsAt: '2026-01-01 00:00:05',
        );

        $updated = $status->with(queue: ['u3']);

        $this->assertSame(['u3'], $updated->queue);
        $this->assertTrue($updated->started);
        $this->assertSame(1, $updated->round);
        $this->assertSame('2026-01-01 00:01:05', $updated->time);
        $this->assertSame('apple', $updated->term);
        $this->assertSame(2, $updated->guesses);
        $this->assertSame(4, $updated->turn);
        $this->assertSame(1, $updated->turnInRound);
        $this->assertSame('2026-01-01 00:00:05', $updated->startsAt);
        $this->assertSame(['u2', 'u3'], $status->queue);
    }

    public function test_with_rejects_unknown_fields(): void
    {
        $user = new RoomUser(id: 'u1', name: 'Ana', score: 0, guesses: 0, correct_guesses: 0, guessed: false);

        $this->expectException(Error::class);

        $user->with(scroe: 10);
    }
}
