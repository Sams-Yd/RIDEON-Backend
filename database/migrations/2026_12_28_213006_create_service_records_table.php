<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Menyimpan riwayat penyelesaian servis kendaraan
        Schema::create('service_records', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();

            $table->foreignId('service_reminder_id')
                ->constrained('service_reminders')
                ->restrictOnDelete();

            $table->date('service_date');
            $table->text('notes')->nullable();
            $table->timestamps();

            // Mempercepat pencarian riwayat servis berdasarkan tanggal
            $table->index(['service_reminder_id', 'service_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_records');
    }
};
