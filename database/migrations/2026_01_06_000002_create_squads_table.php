<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('squads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proker_id')->unique()->constrained('prokers')->cascadeOnDelete();
            $table->foreignId('chair_member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('status', 30)->default('aktif')->index();
            $table->date('dissolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('squads');
    }
};
