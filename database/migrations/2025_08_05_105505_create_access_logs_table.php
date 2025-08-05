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
        Schema::create('access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->foreignId('device_id')->constrained()->onDelete('cascade');
            $table->enum('access_type', ['entrance', 'exit', 'denied']);
            $table->enum('auth_method', ['card', 'fingerprint', 'face', 'password', 'manual']);
            $table->string('auth_identifier')->nullable(); // ID do cartão, digital, etc.
            $table->timestamp('access_time');
            $table->string('device_log_id')->nullable(); // ID do log no dispositivo
            $table->json('device_data')->nullable(); // Dados adicionais do dispositivo
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // Índices para melhor performance
            $table->index(['employee_id', 'access_time']);
            $table->index(['device_id', 'access_time']);
            $table->index('access_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('access_logs');
    }
};
