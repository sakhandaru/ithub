<script lang="ts">
    import { createDroppable } from '@dnd-kit/svelte';
    import ListTodo from 'carbon-icons-svelte/lib/Task.svelte';
    import Plus from 'carbon-icons-svelte/lib/Add.svelte';
    import { Link } from '@inertiajs/svelte';
    import TaskController from '@/actions/App/Http/Controllers/TaskController';
    import { toUrl } from '@/lib/utils';
    import BoardGroup from './BoardGroup.svelte';

    type Workspace = { id: string; name: string };
    type Project = { id: string; name: string; identifier: string; archived_at: string | null };
    type Status = { value: string; label: string };
    type Task = { id: string; identifier: string; title: string; status: string; status_label: string; priority_label: string | null; assignee: { id: number; name: string } | null; due_date: string | null; milestone: { id: string; name: string; target_date: string | null } | null; module: { id: string; name: string; description: string | null } | null };
    type Member = { id: number; name: string; avatar?: string | null };
    type Milestone = { id: string; name: string; target_date?: string | null };
    type Module = { id: string; name: string };
    type Grouping = 'none' | 'assignee' | 'milestone' | 'module';

    let { workspace, project, status, tasks, statuses, allowedTransitions, milestones = [], modules = [], members = [], canAssign = false, grouping = 'none', compact, busyTaskId, disabled, isOverdue, statusVariant, taskDetailUrl, onRequestTransition, onCreateTask }: {
        workspace: Workspace;
        project: Project;
        status: Status;
        tasks: Task[];
        statuses: Status[];
        allowedTransitions: Record<string, string[]>;
        milestones?: Milestone[];
        modules?: Module[];
        members?: Member[];
        canAssign?: boolean;
        grouping?: Grouping;
        compact: boolean;
        busyTaskId: string | null;
        disabled: boolean;
        isOverdue: (task: Task) => boolean;
        statusVariant: (status: string) => 'default' | 'secondary' | 'destructive' | 'outline';
        taskDetailUrl: (taskId: string) => string;
        onRequestTransition: (task: Task, target: string) => void;
        onCreateTask?: (status: string) => void;
    } = $props();

    type TaskGroup = { key: string; label: string; person: Task['assignee']; tasks: Task[] };

    const groupedTasks = $derived.by((): TaskGroup[] => {
        const groups = new Map<string, TaskGroup>();
        if (grouping === 'milestone') {
            for (const milestone of milestones) groups.set(milestone.id, { key: milestone.id, label: milestone.name, person: null, tasks: [] });
            groups.set('no-milestone', { key: 'no-milestone', label: 'Tanpa milestone', person: null, tasks: [] });
        } else if (grouping === 'module') {
            for (const module of modules) groups.set(module.id, { key: module.id, label: module.name, person: null, tasks: [] });
            groups.set('no-module', { key: 'no-module', label: 'Tanpa modul', person: null, tasks: [] });
        } else if (grouping === 'assignee') {
            for (const member of members) groups.set(member.id.toString(), { key: member.id.toString(), label: member.name, person: member, tasks: [] });
            groups.set('unassigned', { key: 'unassigned', label: 'Belum ada PIC', person: null, tasks: [] });
        } else {
            groups.set('all', { key: 'all', label: '', person: null, tasks: [] });
        }

        for (const task of tasks) {
            const key = grouping === 'assignee' ? task.assignee?.id.toString() ?? 'unassigned' : grouping === 'milestone' ? task.milestone?.id ?? 'no-milestone' : task.module?.id ?? 'no-module';
            const group = groups.get(grouping === 'none' ? 'all' : key);
            if (group) group.tasks.push(task);
        }

        return [...groups.values()];
    });

    const droppable = createDroppable({
        get id() { return `column:${status.value}`; },
        get data() { return { type: 'column', status: status.value }; },
    });

    function statusDot(statusValue: string): string {
        return {
            backlog: 'text-slate-500 dark:text-slate-400',
            in_progress: 'text-amber-600 dark:text-amber-400',
            review: 'text-violet-600 dark:text-violet-400',
            done: 'text-emerald-600 dark:text-emerald-400',
            blocked: 'text-rose-600 dark:text-rose-400',
            canceled: 'text-slate-500 dark:text-slate-400',
        }[statusValue] ?? 'text-muted-foreground';
    }
</script>

<section class="flex h-[calc(100dvh-9rem)] max-h-[calc(100dvh-9rem)] min-h-0 w-[min(86vw,18rem)] shrink-0 snap-start flex-col overflow-y-auto rounded-lg bg-neutral-100 p-2 transition-colors dark:bg-neutral-900/70 sm:w-[18.5rem] sm:snap-none lg:w-[19rem] {droppable.isDropTarget ? 'bg-primary/[0.04]' : ''}" aria-label={status.label}>
    <header class="sticky -top-2 z-20 -mx-2 flex items-center justify-between gap-3 bg-neutral-100 px-3 pb-2 pt-2 dark:bg-neutral-900/70"><div class="flex min-w-0 items-center gap-2"><span class="flex size-5 shrink-0 items-center justify-center rounded-full border-2 border-current {statusDot(status.value)} bg-transparent" aria-hidden="true"><span class="size-1.5 rounded-full bg-current"></span></span><h2 class="truncate text-sm font-semibold tracking-tight">{status.label}</h2>{#if status.value === 'review'}<span class="shrink-0 text-[10px] text-muted-foreground">(opsional)</span>{/if}</div><span class="shrink-0 text-xs font-medium tabular-nums text-muted-foreground">{tasks.length}</span></header>
    <div {@attach droppable.attach} class="grid min-h-24 shrink-0 gap-2 rounded-md p-0.5 transition-colors {droppable.isDropTarget ? 'bg-primary/[0.06]' : ''}">
        {#each groupedTasks as group (group.key)}
            <BoardGroup {workspace} {project} {status} {group} {grouping} {statuses} {allowedTransitions} {compact} {busyTaskId} {disabled} {canAssign} {isOverdue} {statusVariant} {taskDetailUrl} {onRequestTransition} />
        {/each}
        {#if tasks.length === 0 && grouping === 'none'}<div class="flex items-center justify-center py-8 text-xs text-muted-foreground"><ListTodo class="mr-2 size-4" aria-hidden="true" />Belum ada Task</div>{/if}
    </div>
    {#if onCreateTask}
        <button type="button" onclick={() => onCreateTask?.(status.value)} class="mt-2 flex min-h-10 shrink-0 items-center gap-2 rounded-md px-2 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"><Plus class="size-4" aria-hidden="true" />Tambah Task</button>
    {:else}
        <Link href={toUrl(TaskController.index({ workspace: workspace.id, project: project.id }, { query: { create: 1, status: status.value, view: 'board' } }))} class="mt-2 flex min-h-10 shrink-0 items-center gap-2 rounded-md px-2 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"><Plus class="size-4" aria-hidden="true" />Tambah Task</Link>
    {/if}
</section>
