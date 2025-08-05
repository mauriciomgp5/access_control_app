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
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('employee_code')->unique();
            $table->string('card_number')->unique()->nullable(); // Número do cartão RFID
            $table->string('fingerprint_id')->unique()->nullable(); // ID da digital
            $table->string('face_id')->unique()->nullable(); // ID facial
            $table->string('email')->unique()->nullable();
            $table->string('phone')->nullable();
            $table->string('position')->nullable();
            $table->foreignId('department_id')->constrained()->onDelete('cascade');
            $table->date('hire_date')->nullable();
            $table->date('termination_date')->nullable();
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
