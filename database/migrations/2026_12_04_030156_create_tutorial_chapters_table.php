<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutorial_chapters', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tutorial_id')->constrained()->cascadeOnDelete();
            $table->string('title', 180);
            $table->longText('content');
            $table->unsignedInteger('position');
            $table->timestamps();
            $table->unique(['tutorial_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutorial_chapters');
    }
};
