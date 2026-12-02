<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table): void {
            $table->text('description')->nullable()->after('name');
            $table->string('icon', 16)->nullable()->after('description');
            $table->string('color', 7)->nullable()->after('icon');
            $table->timestamp('archived_at')->nullable()->after('color');
            $table->foreignId('default_assignee_id')->nullable()->after('archived_at')->constrained('users')->nullOnDelete();
            $table->string('default_status', 30)->nullable()->after('default_assignee_id');
            $table->string('default_priority', 30)->nullable()->after('default_status');
            $table->string('default_view', 30)->nullable()->after('default_priority');
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table): void {
            $table->dropForeign(['default_assignee_id']);
            $table->dropColumn([
                'description',
                'icon',
                'color',
                'archived_at',
                'default_assignee_id',
                'default_status',
                'default_priority',
                'default_view',
            ]);
        });
    }
};
