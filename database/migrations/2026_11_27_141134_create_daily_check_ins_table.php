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
        Schema::create('daily_check_ins', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('check_in_date');
            $table->string('focus', 500);
            $table->string('target_condition', 20);
            $table->text('blockers')->nullable();
            $table->text('help_needed')->nullable();
            $table->text('outside_work')->nullable();
            $table->unsignedTinyInteger('confidence')->nullable();
            $table->string('visibility', 20)->default('manager');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'check_in_date']);
            $table->index(['check_in_date', 'target_condition']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_check_ins');
    }
};
