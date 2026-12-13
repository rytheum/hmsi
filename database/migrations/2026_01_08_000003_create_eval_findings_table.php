<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eval_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('proker_id')->nullable()->constrained('prokers')->nullOnDelete();
            $table->string('indicator_type', 100);
            $table->string('step_status', 50)->default('komunikasi_langsung')->index();
            $table->boolean('escalated_to_chair')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eval_findings');
    }
};
