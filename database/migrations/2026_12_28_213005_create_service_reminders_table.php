<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Menyimpan jadwal servis berdasarkan interval bulan
        Schema::create('service_reminders', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();

            $table->foreignId('vehicle_id')
                ->constrained('vehicles')
                ->restrictOnDelete();

            $table->string('service_type', 100);
            $table->date('last_service_date');
            $table->unsignedSmallInteger('interval_months');
            $table->date('next_service_date');
            $table->text('notes')->nullable();
            $table->timestamps();

            // Mempercepat pencarian jadwal servis berikutnya
            $table->index(['vehicle_id', 'next_service_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_reminders');
    }
};
