<?php

namespace App\Http\Controllers\Settings;

use App\Contracts\UserServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AvatarUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AvatarController extends Controller
{
    public function __construct(
        private UserServiceInterface $userService,
    ) {}

    /**
     * Upload or replace the user's profile picture.
     */
    public function update(AvatarUpdateRequest $request): RedirectResponse
    {
        $this->userService->updateAvatar($request->user(), $request->file('avatar'));

        return to_route('profile.edit');
    }

    /**
     * Remove the user's profile picture.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $this->userService->removeAvatar($request->user());

        return to_route('profile.edit');
    }
}
