<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('performance_goals');
    }

    public function down(): void
    {
        Schema::create('performance_goals', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('expected_outcome');
            $table->date('period_start');
            $table->date('period_end');
            $table->string('type')->default('development');
            $table->json('success_indicators')->nullable();
            $table->string('status')->default('active');
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('visibility')->default('manager');
            $table->text('evidence')->nullable();
            $table->timestamps();
        });
    }
};
