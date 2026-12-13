<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('budget_requests')->cascadeOnDelete();
            $table->string('item_name');
            $table->unsignedInteger('qty')->default(1);
            $table->string('unit', 30)->default('pcs');
            $table->decimal('unit_price', 14, 2);
            $table->decimal('total', 14, 2);
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_items');
    }
};
