<?php

namespace Tests\Feature;

use App\Models\Emprunt;
use App\Models\Livre;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuntimeBIB7VerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_user_and_assign_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'nom' => 'Runtime', 'prenom' => 'Created', 'email' => 'runtime-created@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123', 'role' => 'user',
        ])->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'runtime-created@example.test')->firstOrFail();
        $this->assertTrue($user->active);
        $this->assertSame('user', $user->role);

        $this->put(route('admin.users.update', $user), [
            'nom' => 'Runtime', 'prenom' => 'Updated', 'email' => $user->email, 'role' => 'admin',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame('admin', $user->fresh()->role);
        $this->assertSame('Updated', $user->fresh()->prenom);
    }

    public function test_deactivation_preserves_history_and_is_idempotent_with_legacy_delete(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        $book = Livre::create(['titre' => 'Runtime book', 'auteur' => 'Test', 'genre' => 'Test', 'description' => 'Test']);
        $loan = Emprunt::create(['user_id' => $user->id, 'livre_id' => $book->id, 'date_emprunt' => now(), 'date_retour_prevue' => now()->addDays(14)]);
        $reservation = Reservation::create(['user_id' => $user->id, 'livre_id' => $book->id, 'date_reservation' => now()]);

        $this->actingAs($admin)->patch(route('admin.users.deactivate', $user))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');
        $this->assertFalse($user->fresh()->active);
        $this->assertDatabaseHas('emprunts', ['id' => $loan->id, 'user_id' => $user->id]);
        $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'user_id' => $user->id]);

        $this->patch(route('admin.users.deactivate', $user->fresh()))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');
        $legacyUser = User::factory()->create();
        $this->delete(route('admin.users.destroy', $legacyUser))->assertRedirect(route('admin.users.index'));
        $this->assertFalse($legacyUser->fresh()->active);
    }

    public function test_self_deactivation_and_last_admin_demotion_and_deactivation_are_rejected(): void
    {
        $soleAdmin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($soleAdmin)->patch(route('admin.users.deactivate', $soleAdmin))->assertSessionHas('error');
        $this->assertTrue($soleAdmin->fresh()->active);

        $this->put(route('admin.users.update', $soleAdmin), [
            'nom' => $soleAdmin->nom, 'prenom' => $soleAdmin->prenom, 'email' => $soleAdmin->email, 'role' => 'user',
        ])->assertSessionHas('error');
        $this->assertSame('admin', $soleAdmin->fresh()->role);

        $soleAdmin->forceFill(['active' => false])->save();
        // Simulate an already-authenticated inactive administrator session.
        $inactiveAdmin = User::factory()->create(['role' => 'admin', 'active' => false]);
        $lastActiveAdmin = User::factory()->create(['role' => 'admin', 'active' => true]);
        $this->actingAs($inactiveAdmin)->patch(route('admin.users.deactivate', $lastActiveAdmin))->assertSessionHas('error');
        $this->assertTrue($lastActiveAdmin->fresh()->active);
    }

    public function test_bib6_login_rejects_inactive_user(): void
    {
        $inactive = User::factory()->create(['active' => false]);
        $this->post('/login', ['email' => $inactive->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
