<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GestionCategoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_a_category_and_the_name_is_trimmed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.categories.store'), ['nom' => '  Romans  '])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success', 'Catégorie ajoutée.');

        $this->assertDatabaseHas('categories', ['nom' => 'Romans']);
    }

    public function test_admin_can_edit_a_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $categorie = Categorie::create(['nom' => 'Romans']);

        $this->actingAs($admin)->put(route('admin.categories.update', $categorie), ['nom' => 'Essais'])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSame('Essais', $categorie->fresh()->nom);
    }

    public function test_duplicate_category_is_rejected_even_with_different_capitals(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Categorie::create(['nom' => 'Romans']);

        $this->actingAs($admin)->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), ['nom' => 'rOmAnS'])
            ->assertSessionHasErrors(['nom' => 'Cette catégorie existe déjà.']);

        $this->assertSame(1, Categorie::count());
    }

    public function test_admin_can_keep_the_same_category_name_when_editing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $categorie = Categorie::create(['nom' => 'Romans']);

        $this->actingAs($admin)->put(route('admin.categories.update', $categorie), ['nom' => 'Romans'])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSame(1, Categorie::count());
        $this->assertSame('Romans', $categorie->fresh()->nom);
    }

    public function test_admin_cannot_change_a_category_to_another_existing_name(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $first = Categorie::create(['nom' => 'Romans']);
        $second = Categorie::create(['nom' => 'Essais']);

        $this->actingAs($admin)->put(route('admin.categories.update', $second), ['nom' => 'ROMANS'])
            ->assertSessionHasErrors(['nom' => 'Cette catégorie existe déjà.']);

        $this->assertSame('Essais', $second->fresh()->nom);
        $this->assertSame(2, Categorie::count());
    }

    public function test_student_and_guest_are_refused(): void
    {
        $student = User::factory()->create(['role' => 'user']);

        $this->actingAs($student)->get(route('admin.categories.index'))->assertForbidden();
        $this->get(route('admin.categories.index'))->assertForbidden();
    }
}
