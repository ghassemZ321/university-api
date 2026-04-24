<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->enum('type_note', ['devoir', 'examen', 'rattrapage'])
                  ->default('examen')
                  ->after('matiere_id');
        });

        // Mettre à jour la contrainte unique
        // Supprimer l'ancienne contrainte si elle existe
        try {
            Schema::table('notes', function (Blueprint $table) {
                $table->dropUnique(['etudiant_id', 'matiere_id', 'annee_academique']);
            });
        } catch (\Exception $e) {}

        // Ajouter la nouvelle contrainte avec type_note
        Schema::table('notes', function (Blueprint $table) {
            $table->unique(['etudiant_id', 'matiere_id', 'type_note', 'annee_academique'], 'notes_unique');
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->dropColumn('type_note');
        });
    }
};