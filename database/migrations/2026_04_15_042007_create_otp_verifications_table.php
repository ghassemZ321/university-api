<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utilisateur_id')
                  ->constrained('utilisateurs')
                  ->cascadeOnDelete();
            $table->string('code_otp', 6);
            $table->timestamp('expire_le');
            $table->boolean('est_utilise')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['utilisateur_id', 'est_utilise']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_verifications');
    }
};