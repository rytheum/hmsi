<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('squad_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('squad_id')->constrained('squads')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('field', 100);
            $table->string('role_desc')->nullable();
            $table->timestamps();

            $table->unique(['squad_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('squad_members');
    }
};
