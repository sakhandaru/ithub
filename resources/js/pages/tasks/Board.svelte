<script module lang="ts">
    import { board } from '@/routes/workspaces/projects';

    export const layout = {
        breadcrumbs: [{ title: 'Board', href: board(['', '']) }],
    };
</script>

<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import { DragDropProvider } from '@dnd-kit/svelte';
    import type { DragEndEvent, DragOverEvent, DragStartEvent } from '@dnd-kit/dom';
    import { onMount } from 'svelte';
    import MoveHorizontal from 'carbon-icons-svelte/lib/ArrowsHorizontal.svelte';
    import Rows3 from 'carbon-icons-svelte/lib/List.svelte';
    import TaskController from '@/actions/App/Http/Controllers/TaskController';
    import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
    import TaskTransitionController from '@/actions/App/Http/Controllers/TaskTransitionController';
    import AppHead from '@/components/AppHead.svelte';
    import ProjectContextNav from '@/components/ProjectContextNav.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import { globalHeaderLabels, taskBreadcrumbs } from '@/lib/page-header';
    import { Button } from '@/components/ui/button';
    import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogTitle } from '@/components/ui/dialog';
    import { toUrl } from '@/lib/utils';
    import { toast } from 'svelte-sonner';
    import BoardColumn from '@/components/board/BoardColumn.svelte';

    type Workspace = { id: string; name: string };
    type Project = { id: string; name: string; identifier: string; archived_at: string | null };
    type Status = { value: string; label: string };
    type Task = { id: string; identifier: string; title: string; status: string; status_label: string; priority_label: string | null; assignee: { id: number; name: string } | null; due_date: string | null; milestone: { id: string; name: string; target_date: string | null } | null; module: { id: string; name: string; description: string | null } | null };
    type Member = { id: number; name: string; avatar?: string | null };
    type Milestone = { id: string; name: string; target_date: string | null };
    type Module = { id: string; name: string; description?: string | null };
    type Grouping = 'none' | 'assignee' | 'milestone' | 'module';
    type GroupTarget = { grouping: Exclude<Grouping, 'none'>; key: string };

    type Filters = { status: string; priority: string; assignee: string; requester: string; milestone: string; preset: string; no_deadline: boolean; no_evidence: boolean; search: string; sort: string; direction: string };
    let { workspace, project, tasks, statuses, filters, allowedTransitions, milestones = [], modules = [], members = [], canAssign = false, grouping = 'none', embedded = false, onCreateTask }: { workspace: Workspace; project: Project; tasks: Task[]; statuses: Status[]; filters: Filters; allowedTransitions: Record<string, string[]>; milestones?: Milestone[]; modules?: Module[]; members?: Member[]; canAssign?: boolean; grouping?: Grouping; embedded?: boolean; onCreateTask?: (status: string) => void } = $props();
    let optimisticTasks = $state<Task[]>([]);
    let dragSnapshot = $state<Task[]>([]);
    let draggedTaskId = $state<string | null>(null);
    let invalidDropTarget = $state<string | null>(null);
    let busyTaskId = $state<string | null>(null);
    let transitionTask = $state<Task | null>(null);
    let transitionTarget = $state('');
    let transitionReason = $state('');
    let transitionCompletionNote = $state('');
    let transitionError = $state('');
    let transitionOpen = $state(false);
    let transitionGroupTarget = $state<GroupTarget | null>(null);
    let compact = $state(false);
    const preferencesKey = $derived(`sitop:task-preferences:${page.props.auth?.user?.id ?? 'guest'}:${project.id}`);

    onMount(() => {
        try {
            const stored = localStorage.getItem(preferencesKey);
            if (stored) compact = (JSON.parse(stored) as { compact?: boolean }).compact ?? false;
        } catch {
            compact = false;
        }
    });

    function toggleCompact(): void {
        compact = !compact;
        localStorage.setItem(preferencesKey, JSON.stringify({ compact }));
    }

    $effect(() => {
        optimisticTasks = tasks;
    });

    function tasksFor(status: string): Task[] {
        return optimisticTasks.filter((task) => task.status === status);
    }

    function isOverdue(task: Task): boolean {
        return Boolean(task.due_date && !['done', 'canceled'].includes(task.status) && new Date(`${task.due_date}T23:59:59`) < new Date());
    }

    function statusVariant(status: string): 'default' | 'secondary' | 'destructive' | 'outline' {
        if (status === 'blocked' || status === 'canceled') return 'destructive';
        if (status === 'done') return 'secondary';

        return 'outline';
    }

    const taskQuery = (): Record<string, string | number | undefined> => ({
        preset: filters.preset || undefined,
        status: filters.status || undefined,
        priority: filters.priority || undefined,
        assignee: filters.assignee || undefined,
        requester: filters.requester || undefined,
        milestone: filters.milestone || undefined,
        no_deadline: filters.no_deadline ? 1 : undefined,
        no_evidence: filters.no_evidence ? 1 : undefined,
        search: filters.search || undefined,
        sort: filters.sort || undefined,
        direction: filters.direction || undefined,
    });

    function taskDetailUrl(taskId: string): string {
        return toUrl(TaskController.index({ workspace: workspace.id, project: project.id }, { query: { ...taskQuery(), view: 'board', task: taskId } }));
    }

    function submitTransition(task: Task, target: string, reason: string, completionNote: string, afterSuccess?: () => void): void {
        const previous = optimisticTasks;
        optimisticTasks = optimisticTasks.map((item) => item.id === task.id ? { ...item, status: target, status_label: statuses.find((status) => status.value === target)?.label ?? target } : item);
        busyTaskId = task.id;
        router.post(toUrl(TaskTransitionController.url({ workspace: workspace.id, project: project.id, task: task.id })), {
            status: target,
            reason,
            completion_note: completionNote,
        }, {
            preserveScroll: true,
            onSuccess: () => afterSuccess?.(),
            onFinish: () => { busyTaskId = null; },
            onError: () => { optimisticTasks = previous; toast.error('Perubahan status gagal disimpan. Task dikembalikan ke status sebelumnya.'); },
        });
    }

    function requestTransition(task: Task, target: string, groupTarget: GroupTarget | null = null): void {
        if (task.status === target || project.archived_at) return;
        const needsReason = target === 'blocked' || target === 'canceled' || (task.status === 'done' && target === 'in_progress');
        if (!needsReason) {
            submitTransition(task, target, '', '', groupTarget ? () => persistGroupChange(task, groupTarget) : undefined);
            return;
        }

        transitionTask = task;
        transitionTarget = target;
        transitionReason = '';
        transitionCompletionNote = '';
        transitionError = '';
        transitionGroupTarget = groupTarget;
        transitionOpen = true;
    }

    function confirmTransition(): void {
        if (!transitionTask) return;
        const needsReason = transitionTarget === 'blocked' || transitionTarget === 'canceled' || (transitionTask.status === 'done' && transitionTarget === 'in_progress');
        if (needsReason && !transitionReason.trim()) {
            transitionError = 'Alasan wajib diisi untuk perubahan status ini.';
            return;
        }
        const task = transitionTask;
        const groupTarget = transitionGroupTarget;
        transitionOpen = false;
        submitTransition(task, transitionTarget, transitionReason, transitionCompletionNote, groupTarget ? () => persistGroupChange(task, groupTarget) : undefined);
        transitionGroupTarget = null;
    }

    function cancelTransition(): void {
        transitionOpen = false;
        transitionTask = null;
        transitionTarget = '';
        transitionReason = '';
        transitionCompletionNote = '';
        transitionError = '';
        transitionGroupTarget = null;
    }

    function handleDragStart(event: DragStartEvent): void {
        draggedTaskId = event.operation.source ? String(event.operation.source.id) : null;
        dragSnapshot = optimisticTasks;
        invalidDropTarget = null;
    }

    function targetStatus(event: DragOverEvent): string | null {
        const target = event.operation.target;
        const targetData = target?.data as { status?: string } | undefined;
        if (targetData?.status) return targetData.status;
        const targetId = target?.id;
        if (!targetId) return null;

        const value = String(targetId);
        if (value.startsWith('column:')) return value.slice('column:'.length);

        return optimisticTasks.find((task) => task.id === value)?.status ?? null;
    }

    function targetGroup(event: DragOverEvent): GroupTarget | null {
        const target = event.operation.target;
        const targetData = target?.data as { type?: string; grouping?: Grouping; groupKey?: string } | undefined;
        if (targetData?.type === 'group' && targetData.grouping && targetData.grouping !== 'none' && targetData.groupKey) {
            return { grouping: targetData.grouping, key: targetData.groupKey };
        }
        if (targetData?.type === 'task') {
            const task = optimisticTasks.find((item) => item.id === String(target?.id));
            if (!task || grouping === 'none') return null;
            return { grouping, key: grouping === 'assignee' ? task.assignee?.id.toString() ?? 'unassigned' : grouping === 'milestone' ? task.milestone?.id ?? 'no-milestone' : task.module?.id ?? 'no-module' };
        }
        return null;
    }

    function withGroup(task: Task, target: GroupTarget): Task {
        if (target.grouping === 'milestone') return { ...task, milestone: milestones.find((item) => item.id === target.key) ?? null };
        if (target.grouping === 'module') {
            const module = modules.find((item) => item.id === target.key);
            return { ...task, module: module ? { ...module, description: module.description ?? null } : null };
        }
        return { ...task, assignee: members.find((item) => item.id.toString() === target.key) ?? null };
    }

    function sameGroup(task: Task, target: GroupTarget): boolean {
        const key = target.grouping === 'milestone' ? task.milestone?.id ?? 'no-milestone' : target.grouping === 'module' ? task.module?.id ?? 'no-module' : task.assignee?.id.toString() ?? 'unassigned';
        return key === target.key;
    }

    function persistGroupChange(task: Task, target: GroupTarget): void {
        if (sameGroup(task, target)) return;
        const previous = optimisticTasks;
        optimisticTasks = optimisticTasks.map((item) => item.id === task.id ? withGroup(item, target) : item);
        const route = { workspace: workspace.id, project: project.id, task: task.id };
        if (target.grouping === 'assignee') {
            router.patch(toUrl(TaskController.assign.url(route)), { assignee_id: target.key === 'unassigned' ? null : Number(target.key) }, {
                preserveScroll: true,
                onError: () => { optimisticTasks = previous; toast.error('PIC Task gagal diperbarui. Perubahan dibatalkan.'); },
            });
            return;
        }
        router.patch(toUrl(TaskController.update.url(route)), { [target.grouping === 'milestone' ? 'milestone_id' : 'module_id']: target.key.startsWith('no-') ? null : target.key }, {
            preserveScroll: true,
            onError: () => { optimisticTasks = previous; toast.error(`${target.grouping === 'milestone' ? 'Milestone' : 'Modul'} gagal diperbarui. Perubahan dibatalkan.`); },
        });
    }

    function handleDragOver(event: DragOverEvent): void {
        if (!draggedTaskId) return;
        const status = targetStatus(event);
        if (!status) return;

        const draggedTask = dragSnapshot.find((task) => task.id === draggedTaskId);
        if (draggedTask && status !== draggedTask.status && !allowedTransitions[draggedTask.id]?.includes(status)) {
            invalidDropTarget = status;
            return;
        }

        invalidDropTarget = null;
        const destination = targetGroup(event);
        optimisticTasks = optimisticTasks.map((task) => {
            if (task.id !== draggedTaskId || !draggedTask) return task;
            const updated = { ...draggedTask, status, status_label: statuses.find((item) => item.value === status)?.label ?? status };
            return destination ? withGroup(updated, destination) : updated;
        });
    }

    function resetDragState(): void {
        optimisticTasks = dragSnapshot;
        dragSnapshot = [];
        draggedTaskId = null;
    }

    function handleDragEnd(event: DragEndEvent): void {
        const task = dragSnapshot.find((item) => item.id === draggedTaskId);
        const movedTask = optimisticTasks.find((item) => item.id === draggedTaskId);
        const target = movedTask?.status;
        const rejectedTarget = invalidDropTarget;

        if (event.canceled || !task) {
            resetDragState();
            invalidDropTarget = null;
            return;
        }

        const groupTarget: GroupTarget | null = movedTask && grouping !== 'none'
            ? { grouping, key: grouping === 'assignee' ? movedTask.assignee?.id.toString() ?? 'unassigned' : grouping === 'milestone' ? movedTask.milestone?.id ?? 'no-milestone' : movedTask.module?.id ?? 'no-module' }
            : null;
        const hasGroupChange = Boolean(groupTarget && !sameGroup(task, groupTarget));

        resetDragState();

        invalidDropTarget = null;
        if (rejectedTarget) {
            const targetLabel = statuses.find((status) => status.value === rejectedTarget)?.label ?? rejectedTarget;
            toast.error(`${task.status_label} tidak bisa langsung dipindahkan ke ${targetLabel}.`);
            return;
        }
        if (!target || task.status === target) {
            if (hasGroupChange && groupTarget) persistGroupChange(task, groupTarget);
            return;
        }
        requestTransition(task, target, hasGroupChange ? groupTarget : null);
    }

</script>

{#if !embedded}
    <AppHead title={project.identifier + ' · Board'} />
{/if}

<div class={embedded ? 'min-w-0' : 'flex min-w-0 flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8'}>
    {#if !embedded}
        <PageHeader breadcrumbs={taskBreadcrumbs(page.props.unitContext?.active?.name ?? workspace.name, page.props.unitContext?.active?.id, toUrl(ProjectController.index(workspace.id)), project.name, toUrl(ProjectController.show({ workspace: workspace.id, project: project.id })), toUrl(TaskController.index({ workspace: workspace.id, project: project.id })), tasks.length, globalHeaderLabels.task, page.props.projectContext?.active?.icon)} showSidebarTrigger>
        {#snippet actions()}
            <ProjectContextNav {workspace} {project} active="board" taskQuery={taskQuery()} />
            <Button type="button" variant="outline" class="h-7 gap-1.5 border-border/80 bg-background px-2.5 text-xs text-muted-foreground" aria-pressed={compact} onclick={toggleCompact}><Rows3 class="size-3.5" aria-hidden="true" />{compact ? 'Tampilan nyaman' : 'Tampilan ringkas'}</Button>
            <Link href={toUrl(TaskController.index({ workspace: workspace.id, project: project.id }, { query: taskQuery() }))} class="inline-flex h-7 items-center rounded-md border border-border/80 bg-background px-2.5 text-xs text-muted-foreground hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring">Buka List</Link>
        {/snippet}
    </PageHeader>
    {/if}
    {#if project.archived_at}<div class="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100" role="status">Project ini diarsipkan dan Board bersifat read-only.</div>{/if}
    <div class="flex items-center gap-2 rounded-md border border-border/80 bg-surface-2/50 px-3 py-2 text-xs text-muted-foreground sm:hidden"><MoveHorizontal class="size-4 shrink-0" aria-hidden="true" />Geser ke samping untuk melihat semua status. Gunakan menu pada kartu untuk memindahkan Task.</div>

    <DragDropProvider onDragStart={handleDragStart} onDragOver={handleDragOver} onDragEnd={handleDragEnd}>
        <div class="min-w-0 max-w-full overflow-x-auto overflow-y-hidden pb-4" role="region" aria-label="Board Task">
            <div class="flex w-max min-w-full gap-2.5 snap-x snap-mandatory sm:gap-3 sm:snap-none">
                {#each statuses as status (status.value)}
                    <BoardColumn {workspace} {project} {status} tasks={tasksFor(status.value)} {statuses} {allowedTransitions} {milestones} {modules} {members} {canAssign} {grouping} {compact} {busyTaskId} disabled={!!project.archived_at} {isOverdue} {statusVariant} {taskDetailUrl} onRequestTransition={requestTransition} {onCreateTask} />
                {/each}
            </div>
        </div>
    </DragDropProvider>
</div>

<Dialog bind:open={transitionOpen} onOpenChange={(open) => { if (!open) cancelTransition(); }}>
    <DialogContent class="max-w-lg gap-0 p-0">
        <div class="border-b border-border/70 px-5 py-4 sm:px-6">
            <DialogTitle class="text-base font-semibold tracking-tight">Ubah status Task</DialogTitle>
            <DialogDescription class="mt-1.5 text-sm leading-5">
                {#if transitionTask}<span class="font-medium text-foreground">{transitionTask.identifier}</span> akan dipindahkan ke <span class="font-medium text-foreground">{statuses.find((status) => status.value === transitionTarget)?.label ?? transitionTarget}</span>.{/if}
            </DialogDescription>
        </div>
        <div class="grid gap-4 px-5 py-5 sm:px-6">
        {#if transitionError}<p class="rounded-md border border-destructive/30 bg-destructive/10 px-3 py-2 text-sm text-destructive" role="alert">{transitionError}</p>{/if}
        {#if transitionTarget === 'blocked' || transitionTarget === 'canceled' || (transitionTask?.status === 'done' && transitionTarget === 'in_progress')}
            <label class="grid gap-2 text-sm font-medium" for="board-transition-reason">Alasan perubahan <span class="font-normal text-muted-foreground">· wajib</span><textarea id="board-transition-reason" bind:value={transitionReason} rows={3} class="w-full resize-y rounded-md border border-input bg-background px-3 py-2.5 text-sm font-normal leading-5 outline-none placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring" placeholder="Jelaskan konteks perubahan status"></textarea></label>
        {/if}
        </div>
        <DialogFooter class="border-t border-border/70 px-5 py-3 sm:px-6">
            <Button variant="outline" size="sm" onclick={cancelTransition}>Batal</Button>
            <Button size="sm" onclick={confirmTransition}>Simpan perubahan</Button>
        </DialogFooter>
    </DialogContent>
</Dialog>
