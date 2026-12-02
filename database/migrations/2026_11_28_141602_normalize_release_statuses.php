<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('releases')->where('status', 'draft')->update(['status' => 'planned']);
        DB::table('releases')->where('status', 'released')->update(['status' => 'deploy']);
        Schema::table('releases', function (Blueprint $table): void {
            $table->string('status', 20)->default('planned')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('releases')->where('status', 'active')->update(['status' => 'planned']);
        DB::table('releases')->where('status', 'deploy')->update(['status' => 'released']);
        Schema::table('releases', function (Blueprint $table): void {
            $table->string('status', 20)->default('draft')->change();
        });
    }
};
