<?php

namespace App\Contracts;

use App\DataObjects\RoomSettings;
use Symfony\Component\HttpKernel\Exception\HttpException;

interface TermServiceInterface
{
    /**
     * A random term for the room's language, difficulty and categories (none = any), skipping the excluded values.
     *
     * When nothing matches it widens the pool step by step: any category, then any difficulty, then repeats,
     * then any language, so it always returns a term while the terms collection isn't empty.
     *
     * @param  array<int, string>  $exclude  terms already played this game
     *
     * @throws HttpException 503 when no terms are seeded (run the TermSeeder)
     */
    public function random(RoomSettings $settings, array $exclude = []): string;
}
