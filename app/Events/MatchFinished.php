<?php

namespace App\Events;

use App\Models\Fixture;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MatchFinished implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly Fixture $fixture)
    {
    }

    public function broadcastOn(): array
    {
        return [
            new Channel("fixture.{$this->fixture->id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'match.finished';
    }

    public function broadcastWith(): array
    {
        return [
            'fixture_id' => $this->fixture->id,
            'home_team'  => $this->fixture->home_team_name,
            'away_team'  => $this->fixture->away_team_name,
            'home_score' => $this->fixture->home_score,
            'away_score' => $this->fixture->away_score,
            'status'     => $this->fixture->status,
        ];
    }
}
