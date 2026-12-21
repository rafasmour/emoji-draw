<?php

namespace App\Http\Controllers\Auth;

use App\Contracts\UserServiceInterface;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /** The name EnsureAuthenticated gives new guests; not worth prefilling. */
    private const GENERATED_GUEST_NAME = '/^Guest_[A-Z0-9]{6}$/';

    public function __construct(
        private UserServiceInterface $userService,
    ) {}

    /**
     * Handle an incoming registration request. A guest keeps their user id,
     * room seat and scores: the guest account becomes the registered one.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = $this->userService->register([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ], $request->user());

        event(new Registered($user));

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->intended(route('room.rooms', absolute: false));
    }

    /**
     * Show the registration page. A guest who picked a nickname gets it prefilled as their name.
     */
    public function create(Request $request): Response
    {
        $user = $request->user();
        $nickname = $user?->is_guest && ! preg_match(self::GENERATED_GUEST_NAME, $user->name)
            ? $user->name
            : null;

        return Inertia::render('auth/register', [
            'defaultName' => $nickname,
        ]);
    }
}
