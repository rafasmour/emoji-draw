<?php

namespace App\Http\Controllers\Profile;

use App\Http\Contracts\StatsServiceInterface;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public player profile with lifetime stats; anyone can view anyone's, guests included.
 * Not to be confused with Settings\ProfileController (account settings).
 */
class PlayerProfileController extends Controller
{
    public function __construct(
        private StatsServiceInterface $statsService,
    ) {}

    public function show(Request $request, User $user): Response
    {
        return Inertia::render('profile/show', [
            'player' => [
                'id' => (string) $user->getKey(),
                'name' => $user->name,
                'is_guest' => (bool) $user->is_guest,
                'avatar_url' => $user->avatar_url,
            ],
            'stats' => $this->statsService->forUser($user),
            'is_self' => $request->user()->is($user),
        ]);
    }
}
