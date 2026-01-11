<?php

namespace App\Livewire;

use App\Models\Quiz;
use App\Models\Round;
use App\Models\Team;
use App\Models\TimerState;
use Livewire\Component;

class QuizTimer extends Component
{
    public Quiz $quiz;
    public ?TimerState $timerState = null;

    // Current state
    public ?int $currentRoundId = null;
    public ?int $currentTeamId = null;
    public int $remainingSeconds = 0;
    public string $status = 'idle'; // idle, running, paused, finished
    public int $questionNumber = 1;

    // Track which teams have attempted the current question
    public array $attemptedTeamIds = [];

    // For rapid fire mode
    public array $teamRemainingTimes = [];

    // Computed
    public ?Round $currentRound = null;
    public ?Team $currentTeam = null;

    protected $listeners = ['refreshTimer' => '$refresh'];

    public function mount(Quiz $quiz): void
    {
        $this->quiz = $quiz->load(['rounds.teams', 'teams', 'timerState']);

        // Load or create timer state
        $this->timerState = $this->quiz->timerState ?? TimerState::create([
            'quiz_id' => $this->quiz->id,
            'status' => 'idle',
        ]);

        $this->loadTimerState();
    }

    protected function loadTimerState(): void
    {
        if ($this->timerState) {
            $this->currentRoundId = $this->timerState->round_id;
            $this->currentTeamId = $this->timerState->team_id;
            $this->status = $this->timerState->status ?? 'idle';
            $this->questionNumber = $this->timerState->question_number ?? 1;
            $this->teamRemainingTimes = $this->timerState->team_remaining_times ?? [];
            
            // Load attempted teams from the JSON field (reusing team_remaining_times structure for normal rounds)
            $storedData = $this->timerState->team_remaining_times ?? [];
            $this->attemptedTeamIds = $storedData['attempted_teams'] ?? [];

            // Calculate actual remaining time if running
            if ($this->status === 'running' && $this->timerState->started_at) {
                $elapsed = now()->diffInSeconds($this->timerState->started_at);
                $this->remainingSeconds = max(0, $this->timerState->remaining_seconds - $elapsed);
            } else {
                $this->remainingSeconds = $this->timerState->remaining_seconds ?? 0;
            }

            // Load relationships
            $this->currentRound = $this->currentRoundId ? Round::with('teams')->find($this->currentRoundId) : null;
            $this->currentTeam = $this->currentTeamId ? Team::find($this->currentTeamId) : null;
        }
    }

    protected function saveTimerState(): void
    {
        // Store attempted teams in the JSON field
        $dataToStore = $this->teamRemainingTimes;
        $dataToStore['attempted_teams'] = $this->attemptedTeamIds;
        
        $this->timerState->update([
            'round_id' => $this->currentRoundId,
            'team_id' => $this->currentTeamId,
            'status' => $this->status,
            'remaining_seconds' => $this->remainingSeconds,
            'started_at' => $this->status === 'running' ? now() : null,
            'paused_at' => $this->status === 'paused' ? now() : null,
            'is_passed' => count($this->attemptedTeamIds) > 0,
            'question_number' => $this->questionNumber,
            'team_remaining_times' => $dataToStore,
        ]);
    }

    public function selectRound(int $roundId): void
    {
        $round = Round::with('teams')->find($roundId);
        if (!$round) return;

        $this->currentRound = $round;
        $this->currentRoundId = $roundId;
        $this->currentTeam = null;
        $this->currentTeamId = null;
        $this->status = 'idle';
        $this->attemptedTeamIds = [];
        $this->questionNumber = 1;
        $this->remainingSeconds = 0;

        // Initialize team times for rapid fire
        $this->teamRemainingTimes = [];
        if ($round->isRapidFire()) {
            foreach ($round->teams as $team) {
                $this->teamRemainingTimes[$team->id] = $round->rapid_fire_time;
            }
        }

        $this->saveTimerState();
    }

    public function selectTeam(int $teamId): void
    {
        $team = Team::find($teamId);
        if (!$team) return;

        $this->currentTeam = $team;
        $this->currentTeamId = $teamId;

        // Set timer duration based on round type
        if ($this->currentRound) {
            if ($this->currentRound->isRapidFire()) {
                $this->remainingSeconds = $this->teamRemainingTimes[$teamId] ?? $this->currentRound->rapid_fire_time;
            } else {
                // If this team has already been attempted (shouldn't happen normally), use passed time
                // Otherwise, if any team has attempted, use passed time for new teams
                $this->remainingSeconds = count($this->attemptedTeamIds) > 0
                    ? $this->currentRound->passed_time
                    : $this->currentRound->primary_time;
            }
        }

        $this->status = 'idle';
        $this->saveTimerState();
    }

    public function startTimer(): void
    {
        if (!$this->currentRound || !$this->currentTeam) return;

        // Mark current team as attempting when timer starts
        if ($this->currentRound->isNormal() && !in_array($this->currentTeamId, $this->attemptedTeamIds)) {
            $this->attemptedTeamIds[] = $this->currentTeamId;
        }

        $this->status = 'running';
        $this->saveTimerState();
    }

    public function pauseTimer(): void
    {
        if ($this->status !== 'running') return;

        $this->status = 'paused';
        $this->saveTimerState();
    }

    public function resumeTimer(): void
    {
        if ($this->status !== 'paused') return;

        $this->status = 'running';
        $this->saveTimerState();
    }

    public function stopTimer(): void
    {
        $this->status = 'idle';
        $this->saveTimerState();
    }

    /**
     * Called by Alpine.js every second while timer is running
     */
    public function tick(): void
    {
        if ($this->status !== 'running') return;

        if ($this->remainingSeconds > 0) {
            $this->remainingSeconds--;

            // Update team remaining time for rapid fire
            if ($this->currentRound?->isRapidFire() && $this->currentTeamId) {
                $this->teamRemainingTimes[$this->currentTeamId] = $this->remainingSeconds;
            }

            $this->saveTimerState();
        }

        if ($this->remainingSeconds <= 0) {
            $this->status = 'finished';
            $this->saveTimerState();
        }
    }

    /**
     * Pass question to another team (Normal round only)
     * Can pass through multiple teams until all have attempted
     */
    public function passQuestion(int $toTeamId): void
    {
        if (!$this->currentRound || !$this->currentRound->isNormal()) return;

        // Make sure target team hasn't already attempted
        if (in_array($toTeamId, $this->attemptedTeamIds)) return;

        $team = Team::find($toTeamId);
        if (!$team) return;

        // Add target team to attempted list
        if (!in_array($toTeamId, $this->attemptedTeamIds)) {
            $this->attemptedTeamIds[] = $toTeamId;
        }

        $this->currentTeam = $team;
        $this->currentTeamId = $toTeamId;
        $this->remainingSeconds = $this->currentRound->passed_time;
        $this->status = 'idle';

        $this->saveTimerState();
    }

    /**
     * Get teams that haven't attempted the current question yet
     */
    public function getAvailableTeamsForPass(): array
    {
        if (!$this->currentRound) return [];

        return $this->currentRound->teams
            ->filter(fn ($team) => !in_array($team->id, $this->attemptedTeamIds))
            ->values()
            ->toArray();
    }

    /**
     * Check if current question has been passed (any team has attempted)
     */
    public function isPassed(): bool
    {
        return count($this->attemptedTeamIds) > 1;
    }

    /**
     * Get the pass number (how many times question has been passed)
     */
    public function getPassCount(): int
    {
        return max(0, count($this->attemptedTeamIds) - 1);
    }

    /**
     * Check if all teams have attempted the current question
     */
    public function allTeamsAttempted(): bool
    {
        if (!$this->currentRound) return false;
        
        $totalTeams = $this->currentRound->teams->count();
        return count($this->attemptedTeamIds) >= $totalTeams;
    }

    /**
     * Move to next question (Normal round)
     */
    public function nextQuestion(): void
    {
        if (!$this->currentRound) return;

        $this->questionNumber++;
        $this->attemptedTeamIds = []; // Reset attempted teams for new question
        $this->status = 'idle';
        $this->currentTeam = null;
        $this->currentTeamId = null;
        
        if ($this->currentRound->isNormal()) {
            $this->remainingSeconds = $this->currentRound->primary_time;
        }

        $this->saveTimerState();
    }

    /**
     * Reset the current question timer
     */
    public function resetQuestion(): void
    {
        if (!$this->currentRound) return;

        $this->status = 'idle';
        
        if ($this->currentRound->isRapidFire()) {
            $this->remainingSeconds = $this->currentRound->rapid_fire_time;
            if ($this->currentTeamId) {
                $this->teamRemainingTimes[$this->currentTeamId] = $this->remainingSeconds;
            }
        } else {
            $this->remainingSeconds = count($this->attemptedTeamIds) > 1
                ? $this->currentRound->passed_time
                : $this->currentRound->primary_time;
        }

        $this->saveTimerState();
    }

    /**
     * Reset entire round
     */
    public function resetRound(): void
    {
        if (!$this->currentRound) return;

        $this->status = 'idle';
        $this->attemptedTeamIds = [];
        $this->questionNumber = 1;
        $this->currentTeam = null;
        $this->currentTeamId = null;
        $this->remainingSeconds = 0;

        if ($this->currentRound->isRapidFire()) {
            foreach ($this->currentRound->teams as $team) {
                $this->teamRemainingTimes[$team->id] = $this->currentRound->rapid_fire_time;
            }
        }

        $this->saveTimerState();
    }

    public function getFormattedTime(): string
    {
        $minutes = floor($this->remainingSeconds / 60);
        $seconds = $this->remainingSeconds % 60;
        return sprintf('%02d:%02d', $minutes, $seconds);
    }

    public function render()
    {
        return view('livewire.quiz-timer');
    }
}
