<?php

namespace App\Contracts;

use App\Models\Room;
use App\Models\User;
use Illuminate\Http\UploadedFile;

interface UserServiceInterface
{
    public function findCurrentRoom(User $user): ?Room;

    /**
     * Create an account. When the current user is a guest, that same user is
     * upgraded instead, so their id, room seat and scores carry over.
     *
     * @param  array{name: string, email: string, password: string}  $attributes
     */
    public function register(array $attributes, ?User $current): User;

    /**
     * Save profile changes. A new name also replaces the user's name on their
     * seat in their current room, and the room is told about it.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateProfile(User $user, array $attributes): User;

    /**
     * Store a new profile picture on the public disk, replacing (and deleting)
     * the previous one. The user's room seat shows the new picture.
     */
    public function updateAvatar(User $user, UploadedFile $file): User;

    /**
     * Delete the profile picture, if any; the user falls back to their emoji avatar.
     */
    public function removeAvatar(User $user): User;
}
