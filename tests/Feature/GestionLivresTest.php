<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Livre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GestionLivresTest extends TestCase
{
    use RefreshDatabase;

    public function test_ajout_modification_et_archivage(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => 'admin']);
        $data = ['titre' => 'Titre A', 'auteur' => 'Auteur', 'categorie_id' => Categorie::create(['nom' => 'Roman'])->id, 'description' => 'Texte', 'statut' => 'disponible'];

        $this->actingAs($admin)->get('/admin/livres/create')->assertOk();
        $this->post('/admin/livres', $data + ['nombre_exemplaires' => 2])->assertRedirect('/admin/livres');
        $livre = Livre::firstOrFail();
        $this->assertSame(2, $livre->exemplaires()->count());

        $this->get("/admin/livres/{$livre->id}/edit")->assertOk()->assertSee('Titre A');
        $this->put("/admin/livres/{$livre->id}", ['titre' => 'Titre B', 'nouveaux_exemplaires' => 1] + $data)->assertRedirect('/admin/livres');
        $this->assertSame('Titre B', $livre->fresh()->titre);
        $this->assertSame(3, $livre->exemplaires()->count());
        $this->get('/admin/livres')->assertSee('Titre B')->assertSee('Archiver');

        $this->patch("/admin/livres/{$livre->id}/archive")->assertRedirect('/admin/livres');
        $this->assertTrue($livre->fresh()->estArchive());
        $this->get('/admin/livres')->assertDontSee('Titre B');
        $this->get('/livres')->assertDontSee('Titre B');
        $this->post('/emprunts', ['livre_id' => $livre->id])
            ->assertSessionHasErrors('user_id');
        $this->assertDatabaseCount('emprunts', 0);

        $this->post('/emprunts', ['user_id' => $admin->id, 'livre_id' => $livre->id])
            ->assertSessionHasErrors('livre_id');
        $this->assertDatabaseCount('emprunts', 0);
    }
}
