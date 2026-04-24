<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etudiant_id')
                  ->nullable()
                  ->constrained('etudiants')
                  ->cascadeOnDelete();
            $table->foreignId('televerse_par')
                  ->nullable()
                  ->constrained('utilisateurs')
                  ->nullOnDelete();
            $table->string('type', 50)->nullable();
            $table->string('titre', 255)->default('Document');
            $table->text('chemin_fichier');
            $table->string('nom_original', 255)->nullable();
            $table->unsignedBigInteger('taille_fichier')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};