<?php

namespace App\Events;

use App\Models\Fixture;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MatchUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly Fixture $fixture) {}

    public function broadcastOn(): array
    {
        return [
            new Channel("fixture.{$this->fixture->id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'match.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'fixture_id'      => $this->fixture->id,
            'home_score'      => $this->fixture->home_score,
            'away_score'      => $this->fixture->away_score,
            'home_score_ht'   => $this->fixture->home_score_ht,
            'away_score_ht'   => $this->fixture->away_score_ht,
            'status'          => $this->fixture->status,
            'elapsed_minutes' => $this->fixture->elapsed_minutes,
        ];
    }
}
