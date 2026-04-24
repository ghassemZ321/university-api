<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('semestres', function (Blueprint $table) {
            $table->id();
            $table->enum('nom', ['S1', 'S2', 'S3', 'S4', 'S5', 'S6']);
            $table->foreignId('niveau_id')
                  ->nullable()
                  ->constrained('niveaux')
                  ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('semestres');
    }
};