<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('livres', function (Blueprint $table) {
            $table->foreignId('categorie_id')->nullable()->constrained('categories')->nullOnDelete();
        });

        foreach (DB::table('categories')->get() as $categorie) {
            DB::table('livres')->where('genre', $categorie->nom)->update(['categorie_id' => $categorie->id]);
        }
    }

    public function down(): void
    {
        Schema::table('livres', function (Blueprint $table) {
            $table->dropConstrainedForeignId('categorie_id');
        });
    }
};
