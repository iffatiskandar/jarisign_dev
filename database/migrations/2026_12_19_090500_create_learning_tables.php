<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assessment_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('score', 5, 2)->nullable();
            $table->boolean('passed')->nullable();
            $table->string('status', 16)->default('in_progress');
            $table->string('model_version', 32)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('attempt_frames', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('frame_index');
            $table->json('landmarks')->nullable();
            $table->json('prediction')->nullable();
            $table->float('confidence')->nullable();
            $table->string('model_version', 32)->nullable();
            // Retained 30 days; purged by the P5 retention job.
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('srs_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sign_id')->constrained()->cascadeOnDelete();
            $table->float('stability')->default(0);
            $table->float('difficulty')->default(0);
            $table->unsignedInteger('reps')->default(0);
            $table->unsignedInteger('lapses')->default(0);
            $table->timestamp('due_at')->nullable()->index();
            $table->string('last_grade', 8)->nullable();
            $table->timestamp('last_reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'sign_id']);
        });

        Schema::create('srs_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('srs_card_id')->constrained('srs_cards')->cascadeOnDelete();
            $table->string('grade', 8);
            $table->float('interval_days');
            $table->float('stability')->nullable();
            $table->float('difficulty')->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->json('meta')->nullable();
            $table->timestamp('achieved_at');
            $table->unique(['user_id', 'key']);
        });

        Schema::create('checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->unsignedInteger('streak_days')->default(0);
            $table->unsignedInteger('minutes')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'week_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkins');
        Schema::dropIfExists('milestones');
        Schema::dropIfExists('srs_reviews');
        Schema::dropIfExists('srs_cards');
        Schema::dropIfExists('attempt_frames');
        Schema::dropIfExists('attempts');
    }
};
