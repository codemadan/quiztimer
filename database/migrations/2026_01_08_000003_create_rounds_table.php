<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', ['normal', 'rapid_fire'])->default('normal');
            $table->integer('sort_order')->default(0);
            
            // Timer configuration
            $table->integer('primary_time')->default(30); // Time for primary team (X seconds)
            $table->integer('passed_time')->default(15);  // Time for passed team (Y seconds) - Normal round only
            $table->integer('rapid_fire_time')->default(60); // Total time per team for rapid fire
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rounds');
    }
};

