<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eval_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('indicator_id')->constrained('eval_indicators')->cascadeOnDelete();
            $table->foreignId('evaluator_id')->constrained('members')->cascadeOnDelete();
            $table->string('month', 7)->index();
            $table->decimal('score', 5, 2);
            $table->timestamps();

            $table->unique(['member_id', 'indicator_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eval_scores');
    }
};
