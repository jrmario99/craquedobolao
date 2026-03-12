<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixtures', function (Blueprint $table) {
            $table->id();
            $table->integer('api_id')->unique();
            $table->foreignId('league_id')->constrained();
            $table->string('season');
            $table->string('round');
            $table->dateTime('date');
            $table->string('timezone')->default('UTC');

            // Times desnormalizados para performance
            $table->integer('home_team_api_id');
            $table->string('home_team_name');
            $table->string('home_team_logo')->nullable();
            $table->integer('away_team_api_id');
            $table->string('away_team_name');
            $table->string('away_team_logo')->nullable();

            // Placar
            $table->integer('home_score')->nullable();
            $table->integer('away_score')->nullable();
            $table->integer('home_score_ht')->nullable();
            $table->integer('away_score_ht')->nullable();

            // Status: NS, LIVE, HT, FT, CANC, PST
            $table->string('status')->default('NS');
            $table->integer('elapsed_minutes')->nullable();

            // Inteligência VIP
            $table->boolean('is_hot')->default(false);
            $table->jsonb('probabilities')->nullable();

            // Controle de processamento
            $table->boolean('points_processed')->default(false);
            $table->timestamp('points_processed_at')->nullable();

            $table->timestamps();

            $table->index(['league_id', 'round']);
            $table->index(['status', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixtures');
    }
};
