<?php

use App\Models\PoolMember;
use Illuminate\Support\Facades\Broadcast;

// Canal de placar ao vivo por partida — público
Broadcast::channel('fixture.{fixtureId}', function () {
    return true;
});

// Canal de ranking por bolão — apenas membros
Broadcast::channel('pool.{poolId}', function ($user, $poolId) {
    return PoolMember::where('pool_id', $poolId)
        ->where('user_id', $user->id)
        ->exists();
});

// Canal de notificações pessoais
Broadcast::channel('user.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});
