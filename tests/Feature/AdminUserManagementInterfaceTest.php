<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementInterfaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_sees_account_status_and_only_the_safe_deactivation_action(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $activeUser = User::factory()->create(['nom' => 'Actif', 'active' => true]);
        $inactiveUser = User::factory()->create(['nom' => 'Inactif', 'active' => false]);

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertOk()
            ->assertSee($activeUser->email)
            ->assertSee($inactiveUser->email)
            ->assertSee('Actif')
            ->assertSee('Désactivé')
            ->assertSee(route('admin.users.edit', $activeUser))
            ->assertSee(route('admin.users.deactivate', $activeUser))
            ->assertDontSee('action="'.route('admin.users.destroy', $activeUser).'"', false)
            ->assertDontSee(route('admin.users.deactivate', $inactiveUser));
    }

    public function test_current_admin_is_not_offered_self_deactivation_and_guest_cannot_open_admin_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Votre compte')
            ->assertDontSee(route('admin.users.deactivate', $admin));

        auth()->logout();
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_creation_form_and_validation_keep_non_secret_input_and_show_errors(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $existing = User::factory()->create(['email' => 'duplicate@example.test']);

        $this->actingAs($admin)->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('name="role"', false);

        $this->post(route('admin.users.store'), [
            'nom' => 'Nouveau',
            'prenom' => 'Compte',
            'email' => $existing->email,
            'password' => 'password123',
            'password_confirmation' => 'different123',
            'role' => 'admin',
        ])->assertSessionHasErrors(['email', 'password'])
            ->assertSessionHas('_old_input.nom', 'Nouveau')
            ->assertSessionHas('_old_input.role', 'admin');
    }

    public function test_edit_form_shows_current_status_and_old_values_with_validation_errors(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['nom' => 'Ancien', 'active' => false]);

        $this->actingAs($admin)->get(route('admin.users.edit', $user))
            ->assertOk()
            ->assertSee('Désactivé')
            ->assertSee('value="Ancien"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="_token"', false);

        $this->put(route('admin.users.update', $user), [
            'nom' => '',
            'prenom' => 'Changé',
            'email' => 'email-invalide',
            'role' => 'user',
        ])->assertSessionHasErrors(['nom', 'email'])
            ->assertSessionHas('_old_input.prenom', 'Changé');
    }
}
