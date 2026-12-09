<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('handle')->unique()->nullable()->after('name');
            $table->string('provider')->nullable()->after('handle');
            $table->string('provider_id')->nullable()->after('provider');
            $table->string('avatar_url')->nullable()->after('provider_id');
            $table->foreignId('favorite_team_id')->nullable()->constrained('teams')->after('avatar_url');
            $table->boolean('is_vip')->default(false)->after('favorite_team_id');
            $table->timestamp('vip_expires_at')->nullable()->after('is_vip');

            // Stats X1
            $table->integer('x1_wins')->default(0)->after('vip_expires_at');
            $table->integer('x1_losses')->default(0)->after('x1_wins');
            $table->integer('x1_draws')->default(0)->after('x1_losses');
            $table->integer('x1_streak')->default(0)->after('x1_draws');

            // Push Notifications
            $table->text('push_subscription')->nullable()->after('x1_streak');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['favorite_team_id']);
            $table->dropColumn([
                'handle', 'provider', 'provider_id', 'avatar_url',
                'favorite_team_id', 'is_vip', 'vip_expires_at',
                'x1_wins', 'x1_losses', 'x1_draws', 'x1_streak',
                'push_subscription',
            ]);
        });
    }
};
