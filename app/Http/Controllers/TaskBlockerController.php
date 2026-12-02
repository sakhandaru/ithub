<?php

namespace App\Http\Controllers;

use App\Actions\Activity\RecordActivity;
use App\Http\Requests\StoreTaskBlockerRequest;
use App\Http\Requests\UpdateTaskBlockerRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskBlocker;
use App\Models\Workspace;
use App\Notifications\TaskNotification;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class TaskBlockerController extends Controller
{
    public function store(StoreTaskBlockerRequest $request, Workspace $workspace, Project $project, Task $task, RecordActivity $recordActivity): RedirectResponse
    {
        abort_if($task->blockers()->where('status', 'active')->exists(), 422, 'Task sudah memiliki blocker aktif.');
        $blocker = $task->blockers()->create([...$request->validated(), 'opened_by_id' => $request->user()->id, 'opened_at' => now()]);
        $recordActivity->handle($task, 'task.blocker.created', $request->user(), $workspace, 'Blocker Task dicatat.', [
            'blocker_id' => $blocker->id,
            'type' => $blocker->type,
        ]);
        if ($blocker->owner_id !== null && $blocker->owner_id !== $request->user()->id) {
            $owner = $blocker->owner;
            if ($owner !== null && $owner->can('view', $task)) {
                $owner->notify(new TaskNotification(
                    'blocker',
                    'Bantuan dibutuhkan',
                    "Blocker pada {$task->identifier} membutuhkan perhatian Anda.",
                    route('workspaces.projects.tasks.index', [$workspace, $project, 'task' => $task->id]),
                ));
            }
        }
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Blocker dicatat.']);

        return back();
    }

    public function update(UpdateTaskBlockerRequest $request, Workspace $workspace, Project $project, TaskBlocker $blocker, RecordActivity $recordActivity): RedirectResponse
    {
        $data = $request->validated();
        $data = $data['status'] === 'resolved'
            ? [...$data, 'resolved_at' => now(), 'resolved_by_id' => $request->user()->id]
            : [...$data, 'resolved_at' => null, 'resolved_by_id' => null];
        $blocker->update($data);
        $recordActivity->handle($blocker->task, $data['status'] === 'resolved' ? 'task.blocker.resolved' : 'task.blocker.updated', $request->user(), $workspace, $data['status'] === 'resolved' ? 'Blocker Task diselesaikan.' : 'Blocker Task diperbarui.', [
            'blocker_id' => $blocker->id,
            'status' => $data['status'],
        ]);
        if ($data['status'] === 'resolved' && $blocker->openedBy !== null && $blocker->opened_by_id !== $request->user()->id && $blocker->openedBy->can('view', $blocker->task)) {
            $blocker->openedBy->notify(new TaskNotification(
                'blocker_resolved',
                'Blocker diselesaikan',
                "Blocker pada {$blocker->task->identifier} sudah diselesaikan.",
                route('workspaces.projects.tasks.index', [$workspace, $project, 'task' => $blocker->task->id]),
            ));
        }
        Inertia::flash('toast', ['type' => 'success', 'message' => $data['status'] === 'resolved' ? 'Blocker diselesaikan.' : 'Blocker diperbarui.']);

        return back();
    }
}
