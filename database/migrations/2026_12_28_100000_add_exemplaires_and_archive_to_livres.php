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
            $table->timestamp('archived_at')->nullable();
        });

        Schema::create('exemplaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('livre_id')->constrained('livres')->cascadeOnDelete();
            $table->string('code')->unique();
            $table->timestamps();
        });

        // Un premier exemplaire pour chaque livre déjà enregistré
        foreach (DB::table('livres')->pluck('id') as $id) {
            DB::table('exemplaires')->insert([
                'livre_id' => $id,
                'code' => "LIV-{$id}-1",
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exemplaires');
        Schema::table('livres', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });
    }
};
