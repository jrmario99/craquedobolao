<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fixture_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pool_id')->nullable()->constrained()->nullOnDelete();

            $table->integer('home_guess');
            $table->integer('away_guess');
            $table->integer('points_earned')->default(0);

            $table->jsonb('points_breakdown')->nullable();

            $table->boolean('is_joker')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->timestamp('locked_at')->nullable();

            $table->timestamps();

            // 1 palpite por usuário por partida por bolão (null = avulso/X1)
            $table->unique(['user_id', 'fixture_id', 'pool_id']);
            $table->index(['fixture_id', 'pool_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guesses');
    }
};
