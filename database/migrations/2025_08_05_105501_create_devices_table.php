<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('serial_number')->unique();
            $table->string('ip_address');
            $table->integer('port')->default(80);
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->enum('type', ['entrance', 'exit', 'both'])->default('both');
            $table->string('location')->nullable();
            $table->enum('status', ['online', 'offline', 'maintenance'])->default('offline');
            $table->json('capabilities')->nullable(); // Capacidades do dispositivo (RFID, digital, facial)
            $table->timestamp('last_sync')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
