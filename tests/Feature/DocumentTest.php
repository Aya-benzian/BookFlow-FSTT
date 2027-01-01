<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    private function document(string $titre): Document
    {
        return Document::create(['titre' => $titre, 'type' => 'cours', 'auteur' => 'Auteur Test']);
    }

    public function test_un_visiteur_est_redirige_vers_la_connexion(): void
    {
        $this->get('/documents')->assertRedirect('/login');
    }

    public function test_la_recherche_filtre_les_documents(): void
    {
        $this->document('Cours SQL');
        $this->document('Cours Java');

        $this->actingAs(User::factory()->create())
            ->get('/documents?q=SQL')
            ->assertOk()
            ->assertSee('Cours SQL')
            ->assertDontSee('Cours Java');
    }

    public function test_un_utilisateur_connecte_voit_le_detail(): void
    {
        $document = $this->document('Cours SQL');

        $this->actingAs(User::factory()->create())
            ->get("/documents/{$document->id}")
            ->assertOk()
            ->assertSee('Auteur Test');
    }
}