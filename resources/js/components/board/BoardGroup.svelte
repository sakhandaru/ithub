<script lang="ts">
    import { createDroppable } from '@dnd-kit/svelte';
    import Flag from 'carbon-icons-svelte/lib/Flag.svelte';
    import Grid from 'carbon-icons-svelte/lib/Grid.svelte';
    import PersonChip from '@/components/PersonChip.svelte';
    import BoardTaskCard from './BoardTaskCard.svelte';

    type Workspace = { id: string; name: string };
    type Project = { id: string; name: string; identifier: string; archived_at: string | null };
    type Status = { value: string; label: string };
    type Task = { id: string; identifier: string; title: string; status: string; status_label: string; priority_label: string | null; assignee: { id: number; name: string; avatar?: string | null } | null; due_date: string | null; milestone: { id: string; name: string; target_date: string | null } | null; module: { id: string; name: string; description: string | null } | null };
    type Grouping = 'none' | 'assignee' | 'milestone' | 'module';
    type TaskGroup = { key: string; label: string; person: Task['assignee']; tasks: Task[] };

    let { workspace, project, status, group, grouping, statuses, allowedTransitions, compact, busyTaskId, disabled, canAssign, isOverdue, statusVariant, taskDetailUrl, onRequestTransition }: {
        workspace: Workspace;
        project: Project;
        status: Status;
        group: TaskGroup;
        grouping: Grouping;
        statuses: Status[];
        allowedTransitions: Record<string, string[]>;
        compact: boolean;
        busyTaskId: string | null;
        disabled: boolean;
        canAssign: boolean;
        isOverdue: (task: Task) => boolean;
        statusVariant: (status: string) => 'default' | 'secondary' | 'destructive' | 'outline';
        taskDetailUrl: (taskId: string) => string;
        onRequestTransition: (task: Task, target: string) => void;
    } = $props();

    const droppable = createDroppable({
        get id() { return `group:${status.value}:${grouping}:${group.key}`; },
        get data() { return { type: 'group', status: status.value, grouping, groupKey: group.key }; },
        get disabled() { return disabled || (grouping === 'assignee' && !canAssign); },
    });
</script>

<div {@attach droppable.attach} class="grid min-h-10 gap-2 rounded-md p-0.5 transition-colors {droppable.isDropTarget ? 'bg-primary/[0.08] ring-1 ring-primary/20' : ''}">
    {#if grouping !== 'none'}
        <div class="flex min-h-6 items-center gap-1.5 px-1 pt-1 text-[11px] font-medium text-muted-foreground">
            {#if grouping === 'assignee'}
                <PersonChip user={group.person} emptyLabel="Belum ada PIC" size="size-4" />
            {:else if grouping === 'milestone'}
                <Flag class="size-3.5 shrink-0" aria-hidden="true" />
                <span class="truncate">{group.label}</span>
            {:else}
                <Grid class="size-3.5 shrink-0" aria-hidden="true" />
                <span class="truncate">{group.label}</span>
            {/if}
        </div>
    {/if}
    {#each group.tasks as task, index (task.id)}
        <BoardTaskCard {workspace} {project} {task} {index} {statuses} {allowedTransitions} {compact} busy={busyTaskId === task.id} {disabled} {isOverdue} {statusVariant} {taskDetailUrl} {onRequestTransition} />
    {/each}
    {#if grouping !== 'none' && group.tasks.length === 0}
        <div class="px-2 py-3 text-[11px] text-muted-foreground">Lepaskan Task di sini</div>
    {/if}
</div>
