<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('location');
            $table->text('description');
            $table->unsignedBigInteger('total_value'); // Stored as integer Naira
            $table->unsignedBigInteger('price_per_unit'); // Stored as integer Naira
            $table->unsignedInteger('total_units');
            $table->unsignedInteger('available_units');
            $table->decimal('expected_annual_return', 5, 2); // Percentage e.g. 18.50
            $table->string('status')->default('open')->index(); // open, funded, closed
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
