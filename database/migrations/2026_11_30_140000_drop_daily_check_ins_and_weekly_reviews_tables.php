<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('weekly_reviews');
        Schema::dropIfExists('daily_check_ins');
    }

    public function down(): void
    {
        Schema::create('daily_check_ins', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('check_in_date');
            $table->text('focus');
            $table->string('target_condition');
            $table->text('blockers')->nullable();
            $table->text('help_needed')->nullable();
            $table->text('outside_work')->nullable();
            $table->unsignedTinyInteger('confidence')->nullable();
            $table->string('visibility')->default('private');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'check_in_date']);
        });

        Schema::create('weekly_reviews', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->date('week_end');
            $table->json('snapshot')->nullable();
            $table->text('accomplishments')->nullable();
            $table->text('carry_over')->nullable();
            $table->text('blockers')->nullable();
            $table->text('lessons')->nullable();
            $table->text('help_needed')->nullable();
            $table->text('next_focus')->nullable();
            $table->string('status')->default('draft');
            $table->text('manager_note')->nullable();
            $table->string('visibility')->default('manager');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'week_start']);
        });
    }
};
