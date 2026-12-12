<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('entity', 100)->index();
            $table->unsignedBigInteger('entity_id')->nullable()->index();
            $table->string('action', 50)->index();
            $table->json('diff')->nullable();
            $table->timestamp('changed_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
