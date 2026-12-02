<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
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
            $table->string('status', 20)->default('draft');
            $table->text('manager_note')->nullable();
            $table->string('visibility', 20)->default('manager');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'week_start']);
            $table->index(['week_start', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weekly_reviews');
    }
};
