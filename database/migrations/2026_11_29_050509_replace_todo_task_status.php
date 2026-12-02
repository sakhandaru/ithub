<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tasks')->where('status', 'todo')->update(['status' => 'in_progress']);
        DB::table('task_status_events')->where('from_status', 'todo')->update(['from_status' => 'in_progress']);
        DB::table('task_status_events')->where('to_status', 'todo')->update(['to_status' => 'in_progress']);
        DB::table('task_status_events')->whereColumn('from_status', 'to_status')->delete();

        foreach ([
            ['table' => 'saved_views', 'column' => 'filters'],
            ['table' => 'audit_logs', 'column' => 'before'],
            ['table' => 'audit_logs', 'column' => 'after'],
            ['table' => 'activity_logs', 'column' => 'properties'],
            ['table' => 'notifications', 'column' => 'data'],
        ] as $target) {
            DB::table($target['table'])
                ->select(['id', $target['column']])
                ->orderBy('id')
                ->each(function (object $row) use ($target): void {
                    $raw = $row->{$target['column']};
                    if ($raw === null) {
                        return;
                    }

                    $decoded = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);
                    $normalized = $target['table'] === 'notifications'
                        ? self::replaceTodoText($decoded)
                        : self::replaceTodo($decoded);
                    if ($normalized !== $decoded) {
                        DB::table($target['table'])
                            ->where('id', $row->id)
                            ->update([$target['column'] => json_encode($normalized, JSON_THROW_ON_ERROR)]);
                    }
                });
        }
    }

    public function down(): void {}

    private static function replaceTodo(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(self::replaceTodo(...), $value);
        }

        return $value === 'todo' ? 'in_progress' : $value;
    }

    private static function replaceTodoText(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(self::replaceTodoText(...), $value);
        }

        return is_string($value) ? (preg_replace('/\btodo\b/i', 'In Progress', $value) ?? $value) : $value;
    }
};
