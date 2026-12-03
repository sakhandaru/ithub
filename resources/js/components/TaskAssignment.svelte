<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import TaskController from '@/actions/App/Http/Controllers/TaskController';
    import Search from 'carbon-icons-svelte/lib/Search.svelte';
    import Add from 'carbon-icons-svelte/lib/Add.svelte';
    import Close from 'carbon-icons-svelte/lib/Close.svelte';
    import Link from 'carbon-icons-svelte/lib/Link.svelte';
    import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
    import { Input } from '@/components/ui/input';
    import { toUrl } from '@/lib/utils';

    type Task = { id: string; identifier: string; title: string; status: string; module_id: string | null; milestone_id: string | null };
    type AssignmentField = 'module_id' | 'milestone_id';

    let { workspaceId, projectId, targetId, targetName, relationLabel, field, tasks, canManage, archived }: {
        workspaceId: string;
        projectId: string;
        targetId: string;
        targetName: string;
        relationLabel: string;
        field: AssignmentField;
        tasks: Task[];
        canManage: boolean;
        archived: boolean;
    } = $props();

    let search = $state('');
    let saving = $state(false);
    let open = $state(false);
    const assignedTasks = $derived(tasks.filter((task) => task[field] === targetId));
    const availableTasks = $derived(tasks.filter((task) => task[field] !== targetId && `${task.identifier} ${task.title}`.toLowerCase().includes(search.trim().toLowerCase())));
    const statusLabels: Record<string, string> = { backlog: 'Backlog', in_progress: 'In Progress', review: 'Review', done: 'Done', blocked: 'Blocked', canceled: 'Canceled' };
    const statusColors: Record<string, string> = {
        backlog: 'border-slate-500/25 bg-slate-500/10 text-slate-700 dark:text-slate-300',
        in_progress: 'border-amber-500/30 bg-amber-500/10 text-amber-800 dark:text-amber-300',
        review: 'border-violet-500/30 bg-violet-500/10 text-violet-800 dark:text-violet-300',
        done: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-800 dark:text-emerald-300',
        blocked: 'border-rose-500/30 bg-rose-500/10 text-rose-800 dark:text-rose-300',
        canceled: 'border-border bg-muted text-muted-foreground',
    };

    function setAssignment(taskId: string, value: string | null): void {
        router.patch(
            toUrl(TaskController.update({ workspace: workspaceId, project: projectId, task: taskId })),
            { [field]: value },
            { preserveScroll: true, onStart: () => { saving = true; }, onFinish: () => { saving = false; } },
        );
    }
</script>

<div class="mt-3 border-t border-border/50 pt-2">
    <button type="button" aria-haspopup="dialog" aria-expanded={open} class="flex min-h-8 w-full items-center justify-between rounded-md px-2 text-xs text-muted-foreground transition-colors hover:bg-muted/60 hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" onclick={() => { open = true; }}>
        <span class="inline-flex items-center gap-1.5"><Add class="size-3.5" aria-hidden="true" />{canManage && !archived ? 'Atur Task' : 'Lihat Task'}</span>
        <span class="tabular-nums">{assignedTasks.length} terkait</span>
    </button>
</div>

<Dialog bind:open>
    <DialogContent class="max-h-[min(80vh,38rem)] max-w-lg overflow-hidden border-border bg-background p-0 shadow-lg">
        <div class="px-4 pb-3 pt-4 sm:px-5">
            <DialogTitle class="text-sm font-semibold">{relationLabel} · {targetName}</DialogTitle>
            <DialogDescription class="mt-1 text-xs text-muted-foreground">Cari dan hubungkan Task ke {relationLabel.toLowerCase()} ini.</DialogDescription>
        </div>
        <div class="border-y border-border/60 px-4 py-3 sm:px-5">
            <label class="relative block" for={`task-assignment-search-${targetId}`}>
                <Search class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                <Input id={`task-assignment-search-${targetId}`} bind:value={search} placeholder="Cari Task..." class="h-9 border-0 bg-muted/40 pl-9 shadow-none focus-visible:ring-1" />
            </label>
        </div>
        <div class="max-h-[min(52vh,24rem)] overflow-y-auto px-2 py-2 sm:px-3">
            {#if assignedTasks.length > 0}
                <p class="px-2 pb-1 pt-1 text-[11px] font-medium uppercase tracking-wide text-muted-foreground">Sudah terhubung · {assignedTasks.length}</p>
                <ul class="mb-3">
                    {#each assignedTasks as task (task.id)}
                        <li class="grid min-w-0 grid-cols-[4rem_minmax(0,1fr)_5.75rem_1.75rem] items-center gap-2 rounded-md px-2 py-2 text-sm hover:bg-muted/50">
                            <span class="truncate font-medium text-muted-foreground">{task.identifier}</span>
                            <span class="truncate">{task.title}</span>
                            <span class={`hidden w-fit shrink-0 justify-self-start whitespace-nowrap rounded-full border px-2 py-0.5 text-left text-[10px] font-medium sm:inline-flex ${statusColors[task.status] ?? statusColors.backlog}`}>{statusLabels[task.status] ?? task.status}</span>
                            {#if canManage && !archived}
                                <button type="button" class="inline-flex size-7 shrink-0 items-center justify-center rounded text-muted-foreground hover:bg-background hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50" aria-label={`Lepaskan Task ${task.identifier}`} title="Lepaskan" disabled={saving} onclick={() => setAssignment(task.id, null)}><Close class="size-4" aria-hidden="true" /></button>
                            {/if}
                        </li>
                    {/each}
                </ul>
            {:else}
                <div class="px-2 py-4 text-sm text-muted-foreground">Belum ada Task yang terhubung.</div>
            {/if}
            {#if canManage && !archived}
                <div class="my-2 border-t border-border/70" role="separator"></div>
                <p class="px-2 pb-1 pt-1 text-[11px] font-medium uppercase tracking-wide text-muted-foreground">Belum terhubung</p>
                {#if availableTasks.length > 0}
                    <ul>
                        {#each availableTasks as task (task.id)}
                            <li class="grid min-w-0 grid-cols-[4rem_minmax(0,1fr)_5.75rem_5.5rem] items-center gap-2 rounded-md px-2 py-2 hover:bg-muted/50">
                                <span class="truncate font-medium text-muted-foreground">{task.identifier}</span>
                                <span class="truncate text-sm">{task.title}</span>
                                <span class={`hidden w-fit shrink-0 justify-self-start whitespace-nowrap rounded-full border px-2 py-0.5 text-left text-[10px] font-medium sm:inline-flex ${statusColors[task.status] ?? statusColors.backlog}`}>{statusLabels[task.status] ?? task.status}</span>
                                <button type="button" class="inline-flex size-11 shrink-0 items-center justify-center justify-self-end rounded-md text-primary hover:bg-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50" aria-label={`${task[field] ? 'Pindahkan' : 'Hubungkan'} Task ${task.identifier}`} title={task[field] ? 'Pindahkan' : 'Hubungkan'} disabled={saving} onclick={() => setAssignment(task.id, targetId)}><Link class="size-4" aria-hidden="true" /></button>
                            </li>
                        {/each}
                    </ul>
                {:else if search.trim()}
                    <p class="px-2 py-5 text-center text-sm text-muted-foreground">Tidak ada Task yang cocok.</p>
                {:else}
                    <p class="px-2 py-5 text-center text-sm text-muted-foreground">Semua Task sudah terhubung ke {relationLabel.toLowerCase()} ini.</p>
                {/if}
            {/if}
        </div>
    </DialogContent>
</Dialog>
