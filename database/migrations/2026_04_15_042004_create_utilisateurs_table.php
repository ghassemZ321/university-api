<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('utilisateurs', function (Blueprint $table) {
            $table->id();
            $table->string('email', 255)->unique()->nullable();
            $table->string('mot_de_passe', 255);
            $table->enum('role', ['admin', 'etudiant']);
            $table->string('matricule', 50)->unique()->nullable();
            $table->enum('statut', ['actif', 'inactif'])->default('inactif');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('utilisateurs');
    }
};