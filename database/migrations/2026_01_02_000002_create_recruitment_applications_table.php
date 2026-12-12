<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recruitment_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('period_id')->constrained('periods')->cascadeOnDelete();
            $table->foreignId('preferred_division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->foreignId('placed_division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->string('stage', 50)->default('administrasi')->index();
            $table->decimal('score', 5, 2)->nullable();
            $table->boolean('interview_done')->default(false);
            $table->string('status', 30)->default('proses')->index();
            $table->timestamps();

            $table->unique(['member_id', 'period_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recruitment_applications');
    }
};
