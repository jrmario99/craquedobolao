<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RankingUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int $poolId,
        public readonly array $topEntries
    ) {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("pool.{$this->poolId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ranking.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'pool_id' => $this->poolId,
            'ranking' => $this->topEntries,
        ];
    }
}
