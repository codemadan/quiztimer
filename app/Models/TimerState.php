<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimerState extends Model
{
    use HasFactory;

    protected $fillable = [
        'quiz_id',
        'round_id',
        'team_id',
        'status',
        'remaining_seconds',
        'started_at',
        'paused_at',
        'team_remaining_times',
        'question_number',
        'is_passed',
    ];

    protected $casts = [
        'remaining_seconds' => 'integer',
        'started_at' => 'datetime',
        'paused_at' => 'datetime',
        'team_remaining_times' => 'array',
        'question_number' => 'integer',
        'is_passed' => 'boolean',
    ];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function isRunning(): bool
    {
        return $this->status === 'running';
    }

    public function isPaused(): bool
    {
        return $this->status === 'paused';
    }

    public function isIdle(): bool
    {
        return $this->status === 'idle';
    }

    public function isFinished(): bool
    {
        return $this->status === 'finished';
    }

    /**
     * Calculate the actual remaining seconds based on when timer was started
     */
    public function getActualRemainingSeconds(): int
    {
        if ($this->isRunning() && $this->started_at) {
            $elapsed = now()->diffInSeconds($this->started_at);
            return max(0, $this->remaining_seconds - $elapsed);
        }

        return $this->remaining_seconds;
    }

    /**
     * Get remaining time for a specific team in rapid fire mode
     */
    public function getTeamRemainingTime(int $teamId): int
    {
        $times = $this->team_remaining_times ?? [];
        return $times[$teamId] ?? 0;
    }

    /**
     * Set remaining time for a specific team in rapid fire mode
     */
    public function setTeamRemainingTime(int $teamId, int $seconds): void
    {
        $times = $this->team_remaining_times ?? [];
        $times[$teamId] = $seconds;
        $this->team_remaining_times = $times;
    }
}

