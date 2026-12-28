<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Livre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LivreCategorieTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_adds_a_book_with_a_category_and_rename_is_followed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $categorie = Categorie::create(['nom' => 'Romans']);

        $this->actingAs($admin)->post(route('admin.livres.store'), [
            'titre' => 'Test', 'auteur' => 'Auteur', 'description' => 'Description',
            'statut' => 'disponible', 'nombre_exemplaires' => 2,
            'categorie_id' => $categorie->id,
        ])->assertRedirect(route('admin.livres.index'));

        $livre = Livre::firstOrFail();
        $this->assertSame($categorie->id, (int) $livre->categorie_id);
        $this->assertSame('Romans', $livre->genre);

        $categorie->update(['nom' => 'Essais']);
        $this->assertSame('Essais', $livre->fresh()->genre);
    }
}
