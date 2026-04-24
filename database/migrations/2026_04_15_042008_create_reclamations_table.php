<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reclamations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etudiant_id')
                  ->nullable()
                  ->constrained('etudiants')
                  ->cascadeOnDelete();
            $table->foreignId('semestre_id')
                  ->nullable()
                  ->constrained('semestres')
                  ->cascadeOnDelete();
            $table->text('message');
            $table->enum('statut', ['en_attente', 'en_cours', 'resolu', 'rejete'])
                  ->default('en_attente');
            $table->text('reponse')->nullable();
            $table->foreignId('repondu_par')
                  ->nullable()
                  ->constrained('utilisateurs')
                  ->nullOnDelete();
            $table->timestamp('repondu_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reclamations');
    }
};