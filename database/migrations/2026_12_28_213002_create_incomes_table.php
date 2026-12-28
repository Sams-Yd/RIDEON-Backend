<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Menyimpan pendapatan order dan tip customer
        Schema::create('incomes', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('platform', 50);
            $table->decimal('order_amount', 15, 2);
            $table->decimal('tip_amount', 15, 2)->default('0.00');
            $table->date('income_date');
            $table->text('description')->nullable();
            $table->timestamps();

            // Index untuk filter pendapatan dan platform
            $table->index(['user_id', 'income_date']);
            $table->index(['user_id', 'platform', 'income_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incomes');
    }
};
