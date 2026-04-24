<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('niveaux', function (Blueprint $table) {
            $table->id();
            $table->enum('nom', ['L1', 'L2', 'L3'])->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('niveaux');
    }
};