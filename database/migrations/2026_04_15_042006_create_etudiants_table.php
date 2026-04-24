<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etudiants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utilisateur_id')
                  ->constrained('utilisateurs')
                  ->cascadeOnDelete();
            $table->string('nni', 50)->unique();
            $table->string('matricule', 50)->unique();
            $table->string('prenom', 100);
            $table->string('nom', 100);
            $table->foreignId('filiere_id')
                  ->nullable()
                  ->constrained('filieres')
                  ->cascadeOnDelete();
            $table->foreignId('niveau_id')
                  ->nullable()
                  ->constrained('niveaux')
                  ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etudiants');
    }
};