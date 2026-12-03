<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import TaskController from '@/actions/App/Http/Controllers/TaskController';
    import { Button } from '@/components/ui/button';
    import { toUrl } from '@/lib/utils';

    type Task = { id: string; identifier: string; title: string; module_id: string | null; milestone_id: string | null };
    type AssignmentField = 'module_id' | 'milestone_id';

    let { workspaceId, projectId, targetId, field, tasks, canManage, archived }: {
        workspaceId: string;
        projectId: string;
        targetId: string;
        field: AssignmentField;
        tasks: Task[];
        canManage: boolean;
        archived: boolean;
    } = $props();

    let selectedTaskId = $state('');
    let saving = $state(false);
    const assignedTasks = $derived(tasks.filter((task) => task[field] === targetId));

    function setAssignment(taskId: string, value: string | null): void {
        router.patch(
            toUrl(TaskController.update({ workspace: workspaceId, project: projectId, task: taskId })),
            { [field]: value },
            { preserveScroll: true, onStart: () => { saving = true; }, onFinish: () => { saving = false; } },
        );
    }
</script>

<div class="mt-4 border-t border-border/60 pt-3">
    <div class="flex items-center justify-between gap-2">
        <p class="text-xs font-medium text-muted-foreground">Task terkait <span class="tabular-nums">{assignedTasks.length}</span></p>
        {#if canManage && !archived}
            <div class="flex min-w-0 items-center gap-1.5">
                <label class="sr-only" for={`task-assignment-${targetId}`}>Pilih Task untuk ditambahkan</label>
                <select id={`task-assignment-${targetId}`} bind:value={selectedTaskId} class="h-8 min-w-0 max-w-48 rounded-md border border-border bg-background px-2 text-xs text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                    <option value="">Pilih Task</option>
                    {#each tasks as task (task.id)}
                        <option value={task.id}>{task.identifier} · {task.title}</option>
                    {/each}
                </select>
                <Button type="button" variant="outline" class="h-8 px-2 text-xs" disabled={!selectedTaskId || saving} onclick={() => { setAssignment(selectedTaskId, targetId); selectedTaskId = ''; }}>Tambah</Button>
            </div>
        {/if}
    </div>
    {#if assignedTasks.length > 0}
        <ul class="mt-2 space-y-1.5">
            {#each assignedTasks as task (task.id)}
                <li class="flex min-w-0 items-center justify-between gap-2 rounded-md bg-muted/35 px-2 py-1.5 text-xs">
                    <span class="min-w-0 truncate"><span class="font-medium text-muted-foreground">{task.identifier}</span> <span>{task.title}</span></span>
                    {#if canManage && !archived}
                        <button type="button" class="shrink-0 rounded px-1.5 py-1 text-muted-foreground hover:bg-background hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50" aria-label={`Lepaskan Task ${task.identifier}`} disabled={saving} onclick={() => setAssignment(task.id, null)}>Lepaskan</button>
                    {/if}
                </li>
            {/each}
        </ul>
    {:else}
        <p class="mt-2 text-xs text-muted-foreground">Belum ada Task yang dipilih.</p>
    {/if}
</div>
