<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Quiz extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'status',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    public function rounds(): HasMany
    {
        return $this->hasMany(Round::class)->orderBy('sort_order');
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class)->orderBy('sort_order');
    }

    public function timerState(): HasOne
    {
        return $this->hasOne(TimerState::class);
    }

    public function getOrCreateTimerState(): TimerState
    {
        return $this->timerState ?? TimerState::create([
            'quiz_id' => $this->id,
            'status' => 'idle',
        ]);
    }
}

