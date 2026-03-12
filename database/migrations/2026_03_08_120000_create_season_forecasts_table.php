<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('season_forecasts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pool_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('league_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('season');

            // Tipo da aposta
            $table->string('type'); // champion|top4|relegated|top_scorer_team|best_attack|best_defense|finalist

            // Time apostado
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();

            // Posição quando relevante (ex: 2º, 3º colocado para top4; 1º, 2º rebaixado)
            $table->unsignedTinyInteger('position')->nullable();

            // Resolução
            $table->unsignedSmallInteger('points_awarded')->nullable();
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();

            // Cada usuário faz uma aposta por tipo+posição dentro do bolão
            $table->unique(
                ['pool_id', 'user_id', 'type', 'position'],
                'season_forecasts_unique'
            );

            $table->index(['pool_id', 'league_id', 'season']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('season_forecasts');
    }
};
