<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Round extends Model
{
    use HasFactory;

    protected $fillable = [
        'quiz_id',
        'name',
        'type',
        'sort_order',
        'primary_time',
        'passed_time',
        'rapid_fire_time',
    ];

    protected $casts = [
        'type' => 'string',
        'primary_time' => 'integer',
        'passed_time' => 'integer',
        'rapid_fire_time' => 'integer',
        'sort_order' => 'integer',
    ];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'round_team')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    public function isNormal(): bool
    {
        return $this->type === 'normal';
    }

    public function isRapidFire(): bool
    {
        return $this->type === 'rapid_fire';
    }

    public function getTimerDuration(bool $isPassed = false): int
    {
        if ($this->isRapidFire()) {
            return $this->rapid_fire_time;
        }

        return $isPassed ? $this->passed_time : $this->primary_time;
    }
}

