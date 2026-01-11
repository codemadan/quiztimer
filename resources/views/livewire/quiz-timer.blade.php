<div
    x-data="{
        remainingSeconds: @entangle('remainingSeconds'),
        status: @entangle('status'),
        intervalId: null,
        
        init() {
            if (this.status === 'running') this.startInterval();
            this.$watch('status', (v) => v === 'running' ? this.startInterval() : this.stopInterval());
        },
        
        startInterval() {
            this.stopInterval();
            this.intervalId = setInterval(() => {
                if (this.remainingSeconds > 0) {
                    this.remainingSeconds--;
                    if (this.remainingSeconds % 5 === 0) $wire.tick();
                } else {
                    this.stopInterval();
                    $wire.tick();
                }
            }, 1000);
        },
        
        stopInterval() {
            if (this.intervalId) { clearInterval(this.intervalId); this.intervalId = null; }
        },
        
        formatTime(s) {
            return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
        },
        
        getTimerClass() {
            if (this.remainingSeconds <= 5) return 'timer-red';
            if (this.remainingSeconds <= 10) return 'timer-amber';
            return 'timer-white';
        }
    }"
    style="min-height: 100vh; background: #0a0a0a; color: #fff; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;"
>
    <style>
        .timer-white { color: #ffffff; }
        .timer-amber { color: #fbbf24; }
        .timer-red { color: #ef4444; animation: pulse 0.5s ease-in-out infinite alternate; }
        @keyframes pulse { from { opacity: 1; } to { opacity: 0.5; } }
        
        .btn { padding: 16px 32px; font-weight: 600; border-radius: 8px; cursor: pointer; transition: all 0.15s; border: none; }
        .btn-primary { background: #fff; color: #000; }
        .btn-primary:hover { background: #e5e5e5; }
        .btn-secondary { background: #262626; color: #fff; }
        .btn-secondary:hover { background: #333; }
        .btn-ghost { background: transparent; color: #666; }
        .btn-ghost:hover { color: #fff; }
        
        .sidebar-item { display: block; width: 100%; text-align: left; padding: 12px 16px; border-radius: 8px; cursor: pointer; transition: all 0.15s; border: none; background: transparent; color: #999; margin-bottom: 4px; }
        .sidebar-item:hover { background: #1a1a1a; color: #fff; }
        .sidebar-item.active { background: #fff; color: #000; }
        
        .team-item { display: block; width: 100%; text-align: left; padding: 12px 16px; border-radius: 8px; cursor: pointer; transition: all 0.15s; border: none; margin-bottom: 8px; position: relative; }
        .team-item.active { outline: 2px solid #fff; outline-offset: 2px; }
        .team-item.attempted { opacity: 0.5; }
        .team-item .attempted-badge { position: absolute; top: 8px; right: 8px; background: rgba(0,0,0,0.5); color: #fff; font-size: 10px; padding: 2px 6px; border-radius: 4px; }
        
        .section-title { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; color: #666; margin-bottom: 12px; }
        
        .timer-display { font-family: 'JetBrains Mono', 'SF Mono', 'Consolas', monospace; font-size: clamp(6rem, 20vw, 14rem); font-weight: 700; line-height: 1; }
        
        .progress-bar { height: 4px; background: #262626; border-radius: 4px; overflow: hidden; max-width: 400px; margin: 0 auto; }
        .progress-fill { height: 100%; transition: width 0.3s linear; }
        .progress-white { background: #fff; }
        .progress-amber { background: #fbbf24; }
        .progress-red { background: #ef4444; }
        
        .pass-btn { padding: 10px 20px; border-radius: 8px; font-weight: 500; cursor: pointer; border: none; color: #fff; transition: all 0.15s; }
        .pass-btn:hover { transform: scale(1.05); }
        .pass-btn:disabled { opacity: 0.3; cursor: not-allowed; transform: none; }
        
        .badge { display: inline-block; padding: 4px 12px; background: #fbbf24; color: #000; font-size: 12px; font-weight: 700; border-radius: 4px; }
        .badge-info { background: #3b82f6; color: #fff; }
        .badge-danger { background: #ef4444; color: #fff; }
        
        .info-bar { display: flex; align-items: center; justify-content: center; gap: 16px; padding: 12px; background: #1a1a1a; border-radius: 8px; margin-bottom: 24px; }
    </style>

    {{-- Header --}}
    <header style="border-bottom: 1px solid #262626; padding: 20px 24px;">
        <div style="max-width: 1200px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between;">
            <div style="display: flex; align-items: center; gap: 20px;">
                <a href="{{ route('filament.master.resources.quizzes.index') }}" style="color: #666; text-decoration: none;">
                    ← Back
                </a>
                <span style="font-size: 20px; font-weight: 600;">{{ $quiz->name }}</span>
            </div>
            @if($currentRound)
                <div style="display: flex; align-items: center; gap: 16px; font-size: 14px; color: #666;">
                    <span>{{ $currentRound->name }}</span>
                    <span>·</span>
                    <span>Question {{ $questionNumber }}</span>
                    @if($this->getPassCount() > 0)
                        <span class="badge">PASS {{ $this->getPassCount() }}</span>
                    @endif
                </div>
            @endif
        </div>
    </header>

    <div style="max-width: 1200px; margin: 0 auto; padding: 48px 24px;">
        <div style="display: grid; grid-template-columns: 280px 1fr; gap: 48px;">
            
            {{-- Sidebar --}}
            <aside>
                {{-- Rounds --}}
                <div style="margin-bottom: 40px;">
                    <div class="section-title">Rounds</div>
                    @forelse($quiz->rounds as $round)
                        <button
                            wire:click="selectRound({{ $round->id }})"
                            class="sidebar-item {{ $currentRoundId === $round->id ? 'active' : '' }}"
                        >
                            <div style="font-weight: 500;">{{ $round->name }}</div>
                            <div style="font-size: 12px; margin-top: 2px; opacity: 0.7;">
                                {{ $round->type === 'rapid_fire' ? $round->rapid_fire_time.'s per team' : $round->primary_time.'s / '.$round->passed_time.'s' }}
                            </div>
                        </button>
                    @empty
                        <p style="color: #666; font-size: 14px; padding: 16px;">No rounds configured</p>
                    @endforelse
                </div>

                {{-- Teams --}}
                @if($currentRound)
                    <div>
                        <div class="section-title">Teams</div>
                        @forelse($currentRound->teams as $team)
                            @php
                                $hasAttempted = in_array($team->id, $attemptedTeamIds);
                            @endphp
                            <button
                                wire:click="selectTeam({{ $team->id }})"
                                class="team-item {{ $currentTeamId === $team->id ? 'active' : '' }} {{ $hasAttempted ? 'attempted' : '' }}"
                                style="background: {{ $team->color }};"
                            >
                                <div style="font-weight: 600; color: #fff; text-shadow: 0 1px 2px rgba(0,0,0,0.3);">
                                    {{ $team->name }}
                                </div>
                                @if($currentRound->type === 'rapid_fire')
                                    <div style="font-size: 12px; color: rgba(255,255,255,0.8); margin-top: 2px;">
                                        {{ floor(($teamRemainingTimes[$team->id] ?? $currentRound->rapid_fire_time) / 60) }}:{{ str_pad(($teamRemainingTimes[$team->id] ?? $currentRound->rapid_fire_time) % 60, 2, '0', STR_PAD_LEFT) }} left
                                    </div>
                                @endif
                                @if($hasAttempted && $currentRound->isNormal())
                                    <span class="attempted-badge">✓ Attempted</span>
                                @endif
                            </button>
                        @empty
                            <p style="color: #666; font-size: 14px; padding: 16px;">No teams</p>
                        @endforelse
                    </div>
                @endif
            </aside>

            {{-- Main --}}
            <main>
                @if($currentRound && $currentTeam)
                    <div style="text-align: center;">
                        
                        {{-- Pass Info Bar --}}
                        @if($currentRound->isNormal() && count($attemptedTeamIds) > 0)
                            <div class="info-bar">
                                <span style="color: #999;">Attempted:</span>
                                @foreach($currentRound->teams as $team)
                                    @if(in_array($team->id, $attemptedTeamIds))
                                        <span style="display: inline-flex; align-items: center; gap: 6px;">
                                            <span style="width: 10px; height: 10px; border-radius: 50%; background: {{ $team->color }};"></span>
                                            <span style="color: #ccc;">{{ $team->name }}</span>
                                            @if($team->id === $currentTeamId)
                                                <span style="color: #22c55e;">←</span>
                                            @endif
                                        </span>
                                    @endif
                                @endforeach
                                @if(!$this->allTeamsAttempted())
                                    <span style="color: #666;">→</span>
                                    <span style="color: #666;">{{ $currentRound->teams->count() - count($attemptedTeamIds) }} remaining</span>
                                @else
                                    <span class="badge badge-danger">All teams attempted</span>
                                @endif
                            </div>
                        @endif

                        {{-- Team --}}
                        <div style="margin-bottom: 32px;">
                            <div style="display: inline-flex; align-items: center; gap: 12px;">
                                <div style="width: 16px; height: 16px; border-radius: 50%; background: {{ $currentTeam->color }};"></div>
                                <span style="font-size: 28px; font-weight: 600;">{{ $currentTeam->name }}</span>
                                @if($this->getPassCount() > 0)
                                    <span class="badge">Pass #{{ $this->getPassCount() }}</span>
                                @endif
                            </div>
                        </div>

                        {{-- Timer --}}
                        <div style="margin-bottom: 48px;">
                            <div class="timer-display" :class="getTimerClass()">
                                <span x-text="formatTime(remainingSeconds)">{{ $this->getFormattedTime() }}</span>
                            </div>
                            
                            @php
                                $totalTime = $currentRound->isRapidFire() 
                                    ? $currentRound->rapid_fire_time 
                                    : ($this->getPassCount() > 0 ? $currentRound->passed_time : $currentRound->primary_time);
                            @endphp
                            <div class="progress-bar" style="margin-top: 32px;">
                                <div 
                                    class="progress-fill"
                                    :class="{
                                        'progress-white': remainingSeconds > 10,
                                        'progress-amber': remainingSeconds <= 10 && remainingSeconds > 5,
                                        'progress-red': remainingSeconds <= 5
                                    }"
                                    :style="'width: ' + (remainingSeconds / {{ $totalTime ?: 1 }} * 100) + '%'"
                                ></div>
                            </div>
                        </div>

                        {{-- Controls --}}
                        <div style="display: flex; justify-content: center; gap: 12px; margin-bottom: 48px;">
                            @if($status === 'idle' || $status === 'finished')
                                <button wire:click="startTimer" class="btn btn-primary">▶ Start</button>
                            @elseif($status === 'running')
                                <button wire:click="pauseTimer" class="btn btn-secondary">⏸ Pause</button>
                            @elseif($status === 'paused')
                                <button wire:click="resumeTimer" class="btn btn-primary">▶ Resume</button>
                            @endif
                            <button wire:click="resetQuestion" class="btn btn-ghost">↺ Reset</button>
                        </div>

                        {{-- Pass to other teams --}}
                        @php
                            $availableTeams = $this->getAvailableTeamsForPass();
                        @endphp
                        @if($currentRound->isNormal() && count($availableTeams) > 0)
                            <div style="border-top: 1px solid #262626; padding-top: 32px; margin-bottom: 32px;">
                                <p style="color: #666; font-size: 14px; margin-bottom: 16px;">
                                    Pass question to ({{ count($availableTeams) }} team{{ count($availableTeams) > 1 ? 's' : '' }} remaining):
                                </p>
                                <div style="display: flex; justify-content: center; gap: 8px; flex-wrap: wrap;">
                                    @foreach($availableTeams as $team)
                                        <button
                                            wire:click="passQuestion({{ $team['id'] }})"
                                            class="pass-btn"
                                            style="background: {{ $team['color'] }};"
                                        >
                                            → {{ $team['name'] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @elseif($currentRound->isNormal() && $this->allTeamsAttempted())
                            <div style="border-top: 1px solid #262626; padding-top: 32px; margin-bottom: 32px; text-align: center;">
                                <p style="color: #ef4444; font-size: 16px; font-weight: 600;">
                                    ⚠️ All teams have attempted this question
                                </p>
                                <p style="color: #666; font-size: 14px; margin-top: 8px;">
                                    Click "Next Question" to continue
                                </p>
                            </div>
                        @endif

                        {{-- Next --}}
                        @if($currentRound->isNormal())
                            <div>
                                <button wire:click="nextQuestion" class="btn btn-secondary">
                                    Next Question →
                                </button>
                            </div>
                        @endif
                    </div>

                    <div style="text-align: center; margin-top: 64px;">
                        <button wire:click="resetRound" wire:confirm="Reset entire round?" 
                            style="background: none; border: none; color: #444; font-size: 13px; cursor: pointer;">
                            Reset round
                        </button>
                    </div>

                @else
                    <div style="text-align: center; padding: 80px 0;">
                        <div class="timer-display" style="color: #333;">00:00</div>
                        <p style="color: #666; font-size: 18px; margin-top: 24px;">
                            @if(!$currentRound)
                                ← Select a round to begin
                            @else
                                ← Select a team to start
                            @endif
                        </p>
                    </div>
                @endif
            </main>
        </div>
    </div>

    <audio id="timerEndSound" preload="auto">
        <source src="data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2teleSkAAABvnNbenVYGBlON0dywXRcAAFOK0t2uWBMAAFOK0t6uWBMAAFOK0t6uWBIAAFOK0t6uWBIAAFOK0t6uWBIAAFOK0t6uWBIAAFOK0t6uWBIAAFOK0t6uWBIAAFOK0t6uWBIAAFOK0t6uWBIAAA==" type="audio/wav">
    </audio>
</div>
