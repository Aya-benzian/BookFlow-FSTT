<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Keep historical returns recorded by the earlier BIB-15 field.
        DB::table('emprunts')
            ->whereNull('date_retour_effective')
            ->whereNotNull('returned_at')
            ->update([
                'date_retour_effective' => DB::raw('DATE(returned_at)'),
            ]);
    }

    public function down(): void
    {
        // Do not clear canonical return dates when rolling back this data copy.
    }
};
