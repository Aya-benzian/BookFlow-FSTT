<?php

namespace Database\Seeders;

use App\Models\Document;
use Illuminate\Database\Seeder;

class DocumentSeeder extends Seeder
{
    public function run(): void
    {
        Document::firstOrCreate(
            ['titre' => 'Cours de base de données'],
            ['type' => 'cours', 'auteur' => 'Auteur Exemple', 'filiere' => 'LSI', 'annee' => 2026, 'description' => 'Introduction au modèle relationnel et à SQL.']
        );

        Document::firstOrCreate(
            ['titre' => 'Rapport PFE : application web'],
            ['type' => 'pfe', 'auteur' => 'Étudiant Exemple', 'filiere' => 'LSI', 'annee' => 2025, 'description' => 'Conception et réalisation avec Laravel.']
        );
    }
}