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
        Schema::create('performance_goals', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 255);
            $table->text('expected_outcome');
            $table->date('period_start');
            $table->date('period_end');
            $table->string('type', 20)->default('development');
            $table->json('success_indicators')->nullable();
            $table->string('status', 20)->default('active');
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('visibility', 20)->default('manager');
            $table->text('evidence')->nullable();
            $table->foreignUlid('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('task_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['owner_id', 'status']);
            $table->index(['period_start', 'period_end']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('performance_goals');
    }
};
