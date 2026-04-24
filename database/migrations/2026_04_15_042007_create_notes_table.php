<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etudiant_id')
                  ->nullable()
                  ->constrained('etudiants')
                  ->cascadeOnDelete();
            $table->foreignId('matiere_id')
                  ->nullable()
                  ->constrained('matieres')
                  ->cascadeOnDelete();
            $table->decimal('note', 5, 2);
            $table->string('annee_academique', 9)->default('2024-2025');
            $table->timestamps();

            $table->unique(['etudiant_id', 'matiere_id', 'annee_academique'], 'unique_note');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};