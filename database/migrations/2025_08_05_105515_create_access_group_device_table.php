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
        Schema::create('access_group_device', function (Blueprint $table) {
            $table->id();
            $table->foreignId('access_group_id')->constrained()->onDelete('cascade');
            $table->foreignId('device_id')->constrained()->onDelete('cascade');
            $table->enum('access_type', ['entrance', 'exit', 'both'])->default('both');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            // Garantir que um grupo não tenha o mesmo dispositivo duplicado
            $table->unique(['access_group_id', 'device_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('access_group_device');
    }
};
