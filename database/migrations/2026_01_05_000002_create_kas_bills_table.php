<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kas_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('periods')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('month', 7)->index();
            $table->decimal('amount', 12, 2);
            $table->date('due_date');
            $table->string('status', 30)->default('belum_bayar')->index();
            $table->timestamps();

            $table->unique(['period_id', 'member_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kas_bills');
    }
};
