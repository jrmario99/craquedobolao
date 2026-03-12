<?php

namespace App\Events;

use App\Models\Guess;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GuessLocked implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly Guess $guess)
    {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("user.{$this->guess->user_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'guess.locked';
    }

    public function broadcastWith(): array
    {
        return [
            'fixture_id' => $this->guess->fixture_id,
            'pool_id'    => $this->guess->pool_id,
            'locked_at'  => $this->guess->locked_at?->toISOString(),
        ];
    }
}
