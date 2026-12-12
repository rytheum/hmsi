<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('divisions', function (Blueprint $table) {
            $table->foreignId('period_id')->nullable()->after('id')->constrained('periods')->cascadeOnDelete();
        });

        $defaultPeriodId = DB::table('periods')->where('is_active', true)->value('id')
            ?? DB::table('periods')->orderBy('id')->value('id');

        if ($defaultPeriodId) {
            DB::table('divisions')->whereNull('period_id')->update(['period_id' => $defaultPeriodId]);
        }

        Schema::table('divisions', function (Blueprint $table) {
            $table->dropUnique('divisions_name_unique');
            $table->unique(['period_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::table('divisions', function (Blueprint $table) {
            $table->dropUnique(['period_id', 'name']);
            $table->dropConstrainedForeignId('period_id');
            $table->unique('name');
        });
    }
};
