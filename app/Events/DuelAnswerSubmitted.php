<?php
namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DuelAnswerSubmitted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $duelId,
        public readonly int    $userId,
        public readonly int    $score,
        public readonly int    $questionIndex,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("duel.{$this->duelId}")];
    }

    public function broadcastAs(): string
    {
        return 'opponent.answered';
    }

    public function broadcastWith(): array
    {
        return [
            'user_id'        => $this->userId,
            'score'          => $this->score,
            'question_index' => $this->questionIndex,
        ];
    }
}
