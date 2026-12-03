<script module lang="ts">
    import { myTasks } from '@/routes';

    export const layout = { breadcrumbs: [{ title: 'Tugas saya', href: myTasks() }] };
</script>

<script lang="ts">
    import { Form, Link, router } from '@inertiajs/svelte';
    import { createTable, tableFeatures } from '@tanstack/svelte-table';
    import type { ColumnDef } from '@tanstack/svelte-table';
    import CalendarDays from 'carbon-icons-svelte/lib/Calendar.svelte';
    import CircleAlert from 'carbon-icons-svelte/lib/WarningAlt.svelte';
    import Hashtag from 'carbon-icons-svelte/lib/Hashtag.svelte';
    import TextAlignLeft from 'carbon-icons-svelte/lib/TextAlignLeft.svelte';
    import ListBulleted from 'carbon-icons-svelte/lib/ListBulleted.svelte';
    import AppHead from '@/components/AppHead.svelte';
    import DataTable from '@/components/DataTable.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import PageBreadcrumb from '@/components/PageBreadcrumb.svelte';
    import TaskController from '@/actions/App/Http/Controllers/TaskController';
    import DailyPlanController from '@/actions/App/Http/Controllers/DailyPlanController';
    import TaskTransitionController from '@/actions/App/Http/Controllers/TaskTransitionController';
    import Checkmark from 'carbon-icons-svelte/lib/Checkmark.svelte';
    import { toast } from 'svelte-sonner';
    import { myTasks as globalMyTasks } from '@/routes';
    import { toUrl } from '@/lib/utils';
    import { globalHeaderLabels, myTasksBreadcrumbs } from '@/lib/page-header';

    type Scope = 'global' | 'unit';
    type Unit = { id: string; name: string; workspace_id: string; workspace_name: string | null };
    type Task = { id: string; identifier: string; title: string; status: string; status_label: string; priority_label: string | null; due_date: string | null; workspace_id: string; project_id: string; project_name: string; project_identifier: string; unit_name: string | null; effort: string | null; effort_label: string | null; effort_points: number | null; planned_today: boolean; has_active_blocker: boolean };
    type Stats = { total: number; active: number; overdue: number; completed: number };
    type Views = Record<string, number>;
    type Pagination = { current_page: number; last_page: number; total: number; from: number | null; to: number | null; previous_url: string | null; next_url: string | null };

    let { scope, view = 'all', unit, units, tasks, stats, views = {}, pagination, allowedTransitions = {} }: { scope: Scope; view?: string; unit: Unit | null; units: Unit[]; tasks: Task[]; stats: Stats; views?: Views; pagination: Pagination; allowedTransitions?: Record<string, string[]> } = $props();

    const taskUrl = (task: Task): string => toUrl(TaskController.show({ workspace: task.workspace_id, project: task.project_id, task: task.id }));
    const scopeUrl = (nextScope: Scope, nextUnitId?: string): string => nextScope === 'global'
        ? toUrl(globalMyTasks({ query: { view } }))
        : toUrl(globalMyTasks({ query: { unit: nextUnitId ?? unit?.id ?? '', view } }));
    const viewUrl = (nextView: string): string => toUrl(globalMyTasks({ query: { unit: unit?.id ?? '', view: nextView } }));
    const viewLabels: Record<string, string> = { all: 'Semua', today: 'Hari ini', week: 'Minggu ini', unscheduled: 'Belum dijadwalkan', waiting: 'Menunggu', blocked: 'Blocked', overdue: 'Terlambat', completed: 'Selesai' };
    const transitionLabels: Record<string, string> = { in_progress: 'In Progress', review: 'Review', done: 'Done', blocked: 'Blocked', canceled: 'Canceled' };
    const nextTransition: Record<string, string | null> = { backlog: 'in_progress', in_progress: 'done', review: 'done', done: null, blocked: null, canceled: null };
    const nextAllowedTransition = (task: Task): string | null => {
        const target = nextTransition[task.status];

        return target && (allowedTransitions[task.id] ?? []).includes(target) ? target : null;
    };
    function transitionTask(task: Task, target: string): void {
        let reason = '';
        if (['blocked', 'canceled'].includes(target) || (task.status === 'done' && target === 'in_progress')) {
            reason = window.prompt('Masukkan alasan perubahan status:')?.trim() ?? '';
            if (!reason) return;
        }
        router.post(toUrl(TaskTransitionController.url({ workspace: task.workspace_id, project: task.project_id, task: task.id })), { status: target, reason }, {
            preserveScroll: true,
            onError: () => toast.error(`Status ${task.identifier} gagal diperbarui.`),
        });
    }
    const statusOrder = ['backlog', 'in_progress', 'review', 'done', 'blocked', 'canceled'];
    const statusLabels: Record<string, string> = { backlog: 'Backlog', in_progress: 'In Progress', review: 'Review', done: 'Done', blocked: 'Blocked', canceled: 'Canceled' };
    const statusGroupClasses: Record<string, string> = {
        backlog: 'bg-slate-500/10 text-slate-700 dark:text-slate-300',
        in_progress: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
        review: 'bg-violet-500/10 text-violet-700 dark:text-violet-300',
        done: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
        blocked: 'bg-rose-500/10 text-rose-700 dark:text-rose-300',
        canceled: 'bg-slate-500/10 text-slate-700 dark:text-slate-300',
    };
    const priorityTone = (priority: string | null): string => {
        const value = priority?.toLowerCase();
        if (value === 'urgent' || value === 'high' || value === 'tinggi') return 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300';
        if (value === 'medium' || value === 'sedang') return 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300';
        if (value === 'low' || value === 'rendah') return 'bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300';
        return 'bg-surface-2/70 text-muted-foreground';
    };
    const taskGroups = $derived(statusOrder.map((status) => ({ status, label: statusLabels[status], tasks: tasks.filter((task) => task.status === status) })).filter((group) => group.tasks.length > 0));
    const taskFeatures = tableFeatures({});
    const taskColumns: ColumnDef<typeof taskFeatures, Task>[] = [
        { accessorKey: 'identifier', header: 'ID' },
        { accessorKey: 'title', id: 'name', header: 'Nama' },
        { accessorKey: 'project_name', id: 'project', header: 'Project' },
        { accessorKey: 'priority_label', header: 'Priority' },
        { accessorKey: 'due_date', header: 'Deadline' },
        { accessorKey: 'id', id: 'action', header: 'Aksi' },
    ];
    const taskHeaderIcons = {
        identifier: Hashtag,
        name: TextAlignLeft,
        priority_label: CircleAlert,
        due_date: CalendarDays,
    };
    const taskTable = createTable({
        features: taskFeatures,
        columns: taskColumns,
        get data() { return taskGroups.flatMap((group) => group.tasks); },
        getRowId: (task) => task.id,
    });
</script>

<AppHead title="Tugas saya" />

<div class="flex min-w-0 flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader>
        {#snippet leading()}
            <PageBreadcrumb items={myTasksBreadcrumbs(stats.total)} showSidebarTrigger />
        {/snippet}
    </PageHeader>

    {#if units.length > 0}
        <nav class="flex min-w-0 items-center gap-4 overflow-x-auto pb-1" aria-label="Pilih Unit">
            <Link href={scopeUrl('global')} aria-current={scope === 'global' ? 'page' : undefined} class="inline-flex min-h-8 shrink-0 items-center whitespace-nowrap py-1 text-sm {scope === 'global' ? 'font-semibold text-foreground' : 'font-medium text-muted-foreground hover:text-foreground'} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">Semua Unit</Link>
            {#each units as availableUnit (availableUnit.id)}
                <Link href={scopeUrl('unit', availableUnit.id)} aria-current={scope === 'unit' && unit?.id === availableUnit.id ? 'page' : undefined} class="inline-flex min-h-8 shrink-0 items-center whitespace-nowrap py-1 text-sm {scope === 'unit' && unit?.id === availableUnit.id ? 'font-semibold text-foreground' : 'font-medium text-muted-foreground hover:text-foreground'} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">{availableUnit.name}</Link>
            {/each}
        </nav>
    {/if}

    <nav class="flex w-fit min-w-0 max-w-full items-center gap-1 overflow-x-auto rounded-full bg-muted/70 p-1" aria-label="Sudut pandang Tugas saya">
        {#each Object.entries(viewLabels) as [key, label]}
            <Link href={viewUrl(key)} aria-current={view === key ? 'page' : undefined} class="inline-flex min-h-8 shrink-0 items-center gap-1.5 rounded-full px-3 text-xs transition-colors {view === key ? 'bg-muted-foreground/15 font-semibold text-foreground' : 'font-medium text-muted-foreground hover:bg-background/70 hover:text-foreground'} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">{label}<span class="tabular-nums text-[11px] opacity-70">{views[key] ?? 0}</span></Link>
        {/each}
    </nav>

    <DataTable table={taskTable} caption="Daftar Tugas saya" headerIcons={taskHeaderIcons} wrapperClass="min-w-0 overflow-hidden rounded-lg border border-border/80 bg-card" tableWrapperClass="w-full overflow-x-auto" tableClass="w-full min-w-[58rem] whitespace-nowrap text-left text-xs" headerClass="border-b border-border/70 bg-muted/25 px-3 py-2.5 text-xs font-medium text-muted-foreground">
        {#snippet children(row)}
            {@const task = row.original}
            {@const previousTask = row.index > 0 ? taskTable.getRowModel().rows[row.index - 1]?.original : null}
            {#if !previousTask || previousTask.status !== task.status}
                {@const group = taskGroups.find((item) => item.status === task.status)}
                <tr class={statusGroupClasses[task.status] ?? 'bg-muted text-foreground'}><th colspan="6" class="px-4 py-2.5 text-left text-xs font-semibold"><span class="inline-flex items-center gap-2"><span class="size-2 rounded-full bg-current" aria-hidden="true"></span>{group?.label ?? task.status_label} <span class="font-normal opacity-70">{group?.tasks.length ?? 0}</span></span></th></tr>
            {/if}
            <tr class="transition-colors hover:bg-accent/40">
                <td class="w-24 px-3 py-2.5 align-top font-mono text-xs tracking-tight text-muted-foreground">{task.identifier}</td>
                <td class="min-w-[22rem] px-3 py-2.5"><Link href={taskUrl(task)} class="block min-w-0 rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"><span class="block truncate text-sm font-medium">{task.title}</span><span class="mt-1 block truncate text-xs text-muted-foreground">{task.unit_name ?? 'Tanpa Unit'}</span></Link></td>
                <td class="w-48 px-3 py-2.5 text-xs text-muted-foreground"><span class="block max-w-44 truncate">{task.project_name}</span></td>
                <td class="w-36 px-3 py-2.5">{#if task.priority_label}<span class={`inline-flex min-h-7 items-center gap-1 rounded-md px-2 text-xs font-medium ${priorityTone(task.priority_label)}`}><CircleAlert class="size-3.5" aria-hidden="true" />{task.priority_label}</span>{:else}<span class="text-xs text-muted-foreground">Belum diatur</span>{/if}</td>
                <td class="w-40 px-3 py-2.5 text-xs text-muted-foreground">{task.due_date ?? 'Tanpa deadline'}</td>
                <td class="w-40 px-3 py-2.5 text-right">{#if nextAllowedTransition(task)}<button type="button" class="inline-flex min-h-8 items-center gap-1.5 rounded-md border border-border/80 px-2.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" onclick={() => transitionTask(task, nextAllowedTransition(task)!)}><Checkmark class="size-3.5" aria-hidden="true" />Tandai {transitionLabels[nextAllowedTransition(task)!]}</button>{/if}</td>
            </tr>
        {/snippet}
        {#snippet empty()}
            <div class="flex min-h-56 flex-col items-center justify-center px-6 py-12 text-center"><ListBulleted class="size-8 text-muted-foreground" aria-hidden="true" /><h2 class="mt-4 text-sm font-semibold">Belum ada tugas</h2><p class="mt-1 text-sm text-muted-foreground">Task yang ditugaskan kepada Anda akan muncul di sini.</p></div>
        {/snippet}
        {#snippet footer()}
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border/70 px-3 py-2.5 text-xs text-muted-foreground">
                <span>{pagination.from ?? 0}–{pagination.to ?? 0} dari {pagination.total} Task</span>
                {#if pagination.last_page > 1}
                    <div class="flex items-center gap-2">
                        {#if pagination.previous_url}<Link href={pagination.previous_url} preserveScroll class="rounded-md border border-border px-2.5 py-1.5 hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">Sebelumnya</Link>{/if}
                        <span>Halaman {pagination.current_page} dari {pagination.last_page}</span>
                        {#if pagination.next_url}<Link href={pagination.next_url} preserveScroll class="rounded-md border border-border px-2.5 py-1.5 hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">Berikutnya</Link>{/if}
                    </div>
                {/if}
            </div>
        {/snippet}
    </DataTable>
</div>
