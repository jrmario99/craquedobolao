<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('owner_id')->constrained('users');
            $table->foreignId('league_id')->constrained();
            $table->string('season');

            /*
             * settings JSONB — configuração customizável pelo criador:
             * {
             *   "scoring": {
             *     "exact_score": 10,
             *     "winner_plus_diff": 7,
             *     "winner_only": 5,
             *     "draw_not_exact": 4,
             *     "wrong": 0
             *   },
             *   "game_mode": "classic",       // classic | shooter | retranqueiro
             *   "max_members": 10,             // null = ilimitado (VIP)
             *   "joker_enabled": true,
             *   "long_term_bets_enabled": false,
             *   "round_weight_enabled": false,
             *   "round_weight_start": 30,
             *   "round_weight_multiplier": 1.5
             * }
             */
            $table->jsonb('settings');

            $table->string('invite_code')->unique();
            $table->boolean('is_public')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pools');
    }
};
