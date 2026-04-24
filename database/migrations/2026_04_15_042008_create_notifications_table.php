<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utilisateur_id')
                  ->constrained('utilisateurs')
                  ->cascadeOnDelete();
            $table->string('titre', 255)->nullable();
            $table->text('message');
            $table->string('type', 50)->default('general');
            $table->boolean('lu')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['utilisateur_id', 'lu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};