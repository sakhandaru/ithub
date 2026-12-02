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
        Schema::create('daily_plan_items', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('daily_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('task_id')->constrained()->cascadeOnDelete();
            $table->string('category', 20)->default('supporting');
            $table->string('state', 20)->default('planned');
            $table->unsignedSmallInteger('position')->default(0);
            $table->date('carried_over_to')->nullable();
            $table->timestamps();

            $table->unique(['daily_plan_id', 'task_id']);
            $table->index(['daily_plan_id', 'state', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_plan_items');
    }
};
