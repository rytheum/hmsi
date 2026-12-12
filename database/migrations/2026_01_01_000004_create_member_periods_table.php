<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('period_id')->constrained('periods')->cascadeOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->string('position')->nullable();
            $table->string('role', 30)->default('anggota')->index();
            $table->string('status', 30)->default('aktif')->index();
            $table->timestamps();

            $table->unique(['member_id', 'period_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_periods');
    }
};
