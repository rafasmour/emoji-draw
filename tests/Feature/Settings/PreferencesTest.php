<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_update_preferences(): void
    {
        $guest = User::factory()->create([
            'is_guest' => true,
            'preferences' => ['volume' => 100, 'mute' => false],
        ]);

        $this->actingAs($guest)
            ->patchJson(route('preferences.update'), ['mute' => true])
            ->assertOk()
            ->assertExactJson(['preferences' => ['volume' => 100, 'mute' => true]]);

        $this->assertSame(['volume' => 100, 'mute' => true], $guest->refresh()->soundPreferences());
    }

    public function test_user_without_stored_preferences_can_update_them(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patchJson(route('preferences.update'), ['volume' => 40, 'mute' => false])
            ->assertOk()
            ->assertJsonPath('preferences.volume', 40)
            ->assertJsonPath('preferences.mute', false);

        $this->assertSame(['volume' => 40, 'mute' => false], $user->refresh()->soundPreferences());
    }

    public function test_partial_update_keeps_the_other_preference(): void
    {
        $user = User::factory()->create(['preferences' => ['volume' => 25, 'mute' => true]]);

        $this->actingAs($user)
            ->patchJson(route('preferences.update'), ['volume' => 60])
            ->assertOk();

        $this->assertSame(['volume' => 60, 'mute' => true], $user->refresh()->soundPreferences());
    }

    public function test_preferences_are_validated(): void
    {
        $user = User::factory()->create(['preferences' => ['volume' => 50, 'mute' => false]]);

        $this->actingAs($user)
            ->patchJson(route('preferences.update'), ['volume' => 150, 'mute' => 'loud'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['volume', 'mute']);

        $this->actingAs($user)
            ->patchJson(route('preferences.update'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['volume', 'mute']);

        $this->assertSame(['volume' => 50, 'mute' => false], $user->refresh()->soundPreferences());
    }

    public function test_non_json_update_redirects_back(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('settings.preferences'))
            ->patch(route('preferences.update'), ['volume' => 10])
            ->assertRedirect(route('settings.preferences'));

        $this->assertSame(10, $user->refresh()->soundPreferences()['volume']);
    }

    public function test_unauthenticated_request_cannot_update_preferences(): void
    {
        $this->patchJson(route('preferences.update'), ['mute' => true])->assertUnauthorized();
    }

    public function test_preferences_are_shared_with_every_page(): void
    {
        $user = User::factory()->create(['preferences' => ['volume' => 30, 'mute' => true]]);

        $this->actingAs($user)
            ->get(route('room.rooms'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('preferences.volume', 30)
                ->where('preferences.mute', true)
            );
    }

    public function test_shared_preferences_fall_back_to_defaults(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('room.rooms'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('preferences.volume', 100)
                ->where('preferences.mute', false)
            );
    }

    public function test_preferences_page_renders_with_defaults(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('settings.preferences'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/preferences')
                ->where('preferences.volume', 100)
                ->where('preferences.mute', false)
            );
    }
}
