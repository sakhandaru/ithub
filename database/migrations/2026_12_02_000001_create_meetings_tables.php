<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meetings', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->dateTime('held_at')->nullable();
            $table->string('organizer')->nullable();
            $table->text('agenda')->nullable();
            $table->longText('discussion')->nullable();
            $table->longText('decisions')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->index(['workspace_id', 'held_at']);
        });
        Schema::create('meeting_units', function (Blueprint $table) {
            $table->foreignUlid('meeting_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('unit_id')->constrained()->cascadeOnDelete();
            $table->primary(['meeting_id', 'unit_id']);
        });
        Schema::create('meeting_participants', function (Blueprint $table) {
            $table->foreignUlid('meeting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['meeting_id', 'user_id']);
        });
        Schema::create('meeting_action_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('meeting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('task_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->date('due_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_action_items');
        Schema::dropIfExists('meeting_participants');
        Schema::dropIfExists('meeting_units');
        Schema::dropIfExists('meetings');
    }
};
