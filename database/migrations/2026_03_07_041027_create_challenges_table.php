<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challenger_id')->constrained('users');
            $table->foreignId('challenged_id')->constrained('users');
            $table->foreignId('fixture_id')->constrained();
            $table->foreignId('pool_id')->nullable()->constrained();

            // Status: pending | accepted | declined | countered | completed | cancelled
            $table->string('status')->default('pending');

            // Condições definidas pelo desafiante (ex: "placar_exato", "vitoria_derrota", "empate")
            $table->string('condition_type')->nullable();
            $table->string('terms')->nullable();

            // Se houve contraproposição
            $table->string('counter_condition_type')->nullable();
            $table->string('counter_terms')->nullable();

            $table->foreignId('winner_id')->nullable()->constrained('users');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            // Índice para histórico H2H
            $table->index(['challenger_id', 'challenged_id']);
            $table->index(['fixture_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('challenges');
    }
};
