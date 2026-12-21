<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PreferencesController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/preferences', [
            'preferences' => $request->user()->soundPreferences(),
        ]);
    }

    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'volume' => ['required_without:mute', 'integer', 'min:0', 'max:100'],
            'mute' => ['required_without:volume', 'boolean'],
        ]);

        $user = $request->user();
        $current = $user->soundPreferences();
        $user->update([
            'preferences' => [
                'volume' => (int) ($validated['volume'] ?? $current['volume']),
                'mute' => (bool) ($validated['mute'] ?? $current['mute']),
            ],
        ]);

        if ($request->expectsJson()) {
            return response()->json(['preferences' => $user->soundPreferences()]);
        }

        return back();
    }
}
