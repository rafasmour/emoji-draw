<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin access is a session flag set by entering ADMIN_KEY; there is no admin user.
 */
class AdminSessionController extends Controller
{
    /**
     * Show the key form.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        if ($request->session()->get('admin') === true) {
            return to_route('admin.overview');
        }

        return Inertia::render('admin/login');
    }

    /**
     * Check the key. The attempt is never flashed back into the session.
     */
    public function store(Request $request): RedirectResponse
    {
        $key = $request->input('key');

        if (! is_string($key) || ! hash_equals((string) config('admin.key'), $key)) {
            return back()->withErrors(['key' => 'That key is not right.']);
        }

        $request->session()->regenerate();
        $request->session()->put('admin', true);

        return to_route('admin.overview');
    }

    /**
     * Drop admin access without touching any player login in the same browser.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->forget('admin');
        $request->session()->regenerate();

        return to_route('admin');
    }
}
