<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Persist timer state for refresh handling
        Schema::create('timer_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('round_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            
            // Timer state
            $table->enum('status', ['idle', 'running', 'paused', 'finished'])->default('idle');
            $table->integer('remaining_seconds')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('paused_at')->nullable();
            
            // For rapid fire - track remaining time per team
            $table->json('team_remaining_times')->nullable();
            
            // Question tracking
            $table->integer('question_number')->default(1);
            $table->boolean('is_passed')->default(false);
            
            $table->timestamps();
            
            $table->unique('quiz_id'); // One timer state per quiz
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timer_states');
    }
};

