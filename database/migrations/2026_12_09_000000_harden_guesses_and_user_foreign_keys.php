<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // No Postgres, NULL != NULL: o unique (user_id, fixture_id, pool_id) não impede dois palpites X1
        // (pool_id nulo) do mesmo usuário no mesmo jogo. Índice parcial resolve.
        DB::statement('CREATE UNIQUE INDEX guesses_user_fixture_x1_unique ON guesses (user_id, fixture_id) WHERE pool_id IS NULL');

        // Excluir a conta dava erro 500 (FKs sem ação). Agora apaga o que é só do usuário.
        Schema::table('challenges', function (Blueprint $table) {
            $table->dropForeign(['challenger_id']);
            $table->dropForeign(['challenged_id']);
            $table->dropForeign(['winner_id']);
            $table->foreign('challenger_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('challenged_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('winner_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('pools', function (Blueprint $table) {
            $table->dropForeign(['owner_id']);
            $table->foreign('owner_id')->references('id')->on('users')->cascadeOnDelete();
        });

        // Palpite de bolão apagado vira lixo, não palpite X1 (era nullOnDelete).
        Schema::table('guesses', function (Blueprint $table) {
            $table->dropForeign(['pool_id']);
            $table->foreign('pool_id')->references('id')->on('pools')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('guesses', function (Blueprint $table) {
            $table->dropForeign(['pool_id']);
            $table->foreign('pool_id')->references('id')->on('pools')->nullOnDelete();
        });

        Schema::table('pools', function (Blueprint $table) {
            $table->dropForeign(['owner_id']);
            $table->foreign('owner_id')->references('id')->on('users');
        });

        Schema::table('challenges', function (Blueprint $table) {
            $table->dropForeign(['challenger_id']);
            $table->dropForeign(['challenged_id']);
            $table->dropForeign(['winner_id']);
            $table->foreign('challenger_id')->references('id')->on('users');
            $table->foreign('challenged_id')->references('id')->on('users');
            $table->foreign('winner_id')->references('id')->on('users');
        });

        DB::statement('DROP INDEX IF EXISTS guesses_user_fixture_x1_unique');
    }
};
