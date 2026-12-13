<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prokers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('periods')->cascadeOnDelete();
            $table->foreignId('lead_division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->string('name');
            $table->text('goal')->nullable();
            $table->string('target_participants')->nullable();
            $table->date('planned_date')->nullable()->index();
            $table->decimal('est_budget', 14, 2)->default(0);
            $table->foreignId('fund_source_id')->nullable()->constrained('fund_sources')->nullOnDelete();
            $table->text('success_indicator')->nullable();
            $table->boolean('in_rpk')->default(true);
            $table->string('status', 30)->default('rencana')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prokers');
    }
};
