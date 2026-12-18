<?php

namespace App\Events;

use App\Enums\AchievementMetrics;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserAchievementMetricCheckEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $user_id;
    public AchievementMetrics $metric;
    public ?int $score;
    public ?int $training_id;
    public function __construct(array $data)
    {
        $this->user_id = $data['user_id'];
        $this->metric = $data['metric'];
        $this->score = $data['score'] ?? null;
        $this->training_id = $data['training_id'] ?? null;
    }
}
