<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proker_partners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proker_id')->constrained('prokers')->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->string('status', 30)->default('rencana');
            $table->timestamps();

            $table->unique(['proker_id', 'partner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proker_partners');
    }
};
