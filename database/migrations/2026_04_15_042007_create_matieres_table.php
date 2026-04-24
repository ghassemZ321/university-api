<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matieres', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 255);
            $table->foreignId('semestre_id')
                  ->nullable()
                  ->constrained('semestres')
                  ->cascadeOnDelete();
            $table->decimal('coefficient', 4, 2)->default(1.00);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matieres');
    }
};