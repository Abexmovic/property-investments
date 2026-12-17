<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('units');
            $table->unsignedBigInteger('price_per_unit'); // Snapshot in integer Naira
            $table->unsignedBigInteger('total_amount'); // Integer Naira
            $table->string('reference')->unique();
            $table->string('status')->default('active')->index();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investments');
    }
};
