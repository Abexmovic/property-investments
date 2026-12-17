<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->string('type')->index(); // deposit, investment, refund, payout
            $table->unsignedBigInteger('amount'); // Integer Naira
            $table->unsignedBigInteger('balance_before'); // Integer Naira
            $table->unsignedBigInteger('balance_after'); // Integer Naira
            $table->string('reference')->unique();
            $table->string('status')->default('completed')->index();
            $table->string('description')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_transactions');
    }
};
