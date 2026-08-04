<?php
namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DuelFinished implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $duelId,
        public readonly int    $winnerId,
        public readonly array  $scores,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("duel.{$this->duelId}")];
    }

    public function broadcastAs(): string
    {
        return 'duel.finished';
    }

    public function broadcastWith(): array
    {
        return [
            'winner_id' => $this->winnerId,
            'scores'    => $this->scores,
        ];
    }
}
