<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Menyimpan kendaraan milik driver
        Schema::create('vehicles', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('brand', 100);
            $table->string('model', 100);
            $table->string('plate_number', 20);
            $table->unsignedSmallInteger('production_year')->nullable();
            $table->timestamps();

            // Mencegah nomor polisi duplikat dalam satu akun
            $table->unique(['user_id', 'plate_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
