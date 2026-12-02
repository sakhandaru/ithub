<script module lang="ts">
    import { analytics } from '@/routes/workspaces';

    export const layout = {
        breadcrumbs: [{ title: 'Analitik', href: analytics('') }],
    };
</script>

<script lang="ts">
    import { Link, router, page } from '@inertiajs/svelte';
    import Activity from 'carbon-icons-svelte/lib/Activity.svelte';
    import ArrowRight from 'carbon-icons-svelte/lib/ArrowRight.svelte';
    import ChartLine from 'carbon-icons-svelte/lib/ChartLine.svelte';
    import WarningAlt from 'carbon-icons-svelte/lib/WarningAlt.svelte';
    import FolderKanban from 'carbon-icons-svelte/lib/FolderTree.svelte';
    import ListTodo from 'carbon-icons-svelte/lib/Task.svelte';
    import UserMultiple from 'carbon-icons-svelte/lib/UserMultiple.svelte';
    import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
    import MemberPerformanceController from '@/actions/App/Http/Controllers/MemberPerformanceController';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import PersonChip from '@/components/PersonChip.svelte';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { formatDateTime } from '@/lib/format-date';
    import { toUrl } from '@/lib/utils';
    import { globalHeaderLabels, unitPageBreadcrumbs } from '@/lib/page-header';

    type Workspace = { id: string; name: string; timezone: string };
    type Unit = { id: string; name: string } | null;
    type ProjectOption = { id: string; name: string; identifier: string };
    type Stats = { projects: number; tasks: number; active_tasks: number; done_tasks: number; completion_rate: number; overdue_tasks: number; blocked_tasks: number; without_assignee: number };
    type StatusCount = { label: string; count: number };
    type TrendPoint = { date: string; label: string; created: number; completed: number };
    type Project = { id: string; name: string; identifier: string; tasks: number; done_tasks: number; active_tasks: number; overdue_tasks: number; blocked_tasks: number; without_assignee: number };
    type ActivityItem = { id: string; action: string; description: string | null; created_at: string; actor: { id: number; name: string } | null };
    type Filters = { period: number; project: string };
    type TeamAttention = { id: number; name: string; active_tasks: number; overdue_tasks: number; active_blockers: number; planned_points: number; active_points: number; capacity_points: number | null; workload_data_complete: boolean };
    type CoordinationSignals = { members_needing_support: number; members_over_capacity: number; blocked_tasks: number; overdue_tasks: number };
    type DataQuality = { weeks: number; relevant_events: number; effort_coverage: number; status_event_coverage: number };

    let { workspace, unit, stats, statusCounts, trend, projects, activities, teamAttention = [], coordinationSignals = { members_needing_support: 0, members_over_capacity: 0, blocked_tasks: 0, overdue_tasks: 0 }, insightReady = false, dataQuality = { weeks: 0, relevant_events: 0, effort_coverage: 0, status_event_coverage: 0 }, filters, projectOptions }: { workspace: Workspace; unit: Unit; stats: Stats; statusCounts: Record<string, StatusCount>; trend: TrendPoint[]; projects: Project[]; activities: ActivityItem[]; teamAttention?: TeamAttention[]; coordinationSignals?: CoordinationSignals; insightReady?: boolean; dataQuality?: DataQuality; filters: Filters; projectOptions: ProjectOption[] } = $props();
    const workspaceTimezone = $derived(page.props.workspaceContext?.active?.timezone ?? workspace.timezone);
    const projectUrl = (project: Project): string => toUrl(ProjectController.show({ workspace: workspace.id, project: project.id }));
    const memberUrl = (member: TeamAttention): string => toUrl(MemberPerformanceController.url(member.id));
    const completion = (project: Project): number => project.tasks > 0 ? Math.round((project.done_tasks / project.tasks) * 100) : 0;
    const maxTrendValue = $derived(Math.max(1, ...trend.map((item) => Math.max(item.created, item.completed))));
    const projectRisk = (project: Project): number => project.blocked_tasks * 100 + project.overdue_tasks * 10 + project.without_assignee;
    const orderedProjects = $derived([...projects].sort((first, second) => projectRisk(second) - projectRisk(first)));
    const attentionProjects = $derived(orderedProjects.filter((project) => projectRisk(project) > 0).slice(0, 6));
    const statusEntries = $derived(Object.entries(statusCounts));
    const statusTotal = $derived(statusEntries.reduce((total, [, item]) => total + item.count, 0));
    const statusColors: Record<string, string> = { backlog: '#94a3b8', in_progress: '#f59e0b', review: '#8b5cf6', done: '#10b981', blocked: '#f43f5e', canceled: '#64748b' };
    const statusColor = (status: string): string => statusColors[status] ?? '#94a3b8';
    const statusPercentage = (count: number): number => statusTotal > 0 ? Math.round((count / statusTotal) * 100) : 0;
    const chartCenter = { x: 150, y: 130 };
    const chartRadius = 86;
    const chartCircumference = 2 * Math.PI * chartRadius;
    const chartGap = 24;
    let activeStatus = $state<string | null>(null);
    const statusMidpoint = (index: number): number => {
        const before = statusEntries.slice(0, index).reduce((total, [, item]) => total + item.count, 0);
        return (before + (statusEntries[index]?.[1].count ?? 0) / 2) / Math.max(statusTotal, 1) * 100;
    };
    const statusOffset = (index: number): number => -statusEntries.slice(0, index).reduce((total, [, item]) => total + (item.count / Math.max(statusTotal, 1)) * chartCircumference, 0);
    const statusLabelPosition = (index: number): { x: number; y: number } => {
        const angle = (statusMidpoint(index) * 3.6 - 90) * (Math.PI / 180);

        return { x: chartCenter.x + Math.cos(angle) * 112, y: chartCenter.y + Math.sin(angle) * 112 };
    };
    const periodLabel = $derived(`${filters.period} hari terakhir`);

    const visitWithFilters = (next: Partial<Filters>): void => {
        router.visit(toUrl(analytics(workspace.id, { query: { period: next.period ?? filters.period, project: next.project ?? filters.project } })), { preserveScroll: true, preserveState: true });
    };

    const trendX = (index: number): number => trend.length <= 1 ? 50 : (index / (trend.length - 1)) * 100;
    const trendY = (value: number): number => 96 - (value / maxTrendValue) * 82;
</script>

<AppHead title="Analitik" />

<div class="mx-auto flex min-w-0 w-full max-w-7xl flex-col gap-6 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader breadcrumbs={unitPageBreadcrumbs(unit?.name ?? globalHeaderLabels.unit, 'analytics', undefined, unit?.id)}>
        {#snippet actions()}
            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <Select value={String(filters.period)} onValueChange={(value) => visitWithFilters({ period: Number(value) })}>
                    <SelectTrigger class="h-9 min-h-9 w-full rounded-md border-border/70 bg-surface-2/70 px-3 text-xs shadow-none sm:w-36" aria-label="Periode analitik"><span>{periodLabel}</span></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="7">7 hari terakhir</SelectItem>
                        <SelectItem value="30">30 hari terakhir</SelectItem>
                        <SelectItem value="90">90 hari terakhir</SelectItem>
                    </SelectContent>
                </Select>
                <Select value={filters.project} onValueChange={(value) => visitWithFilters({ project: value })}>
                    <SelectTrigger class="h-9 min-h-9 w-full max-w-full rounded-md border-border/70 bg-surface-2/70 px-3 text-xs shadow-none sm:w-48" aria-label="Filter Project"><span class="truncate">{projectOptions.find((project) => project.id === filters.project)?.name ?? 'Semua Project'}</span></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">Semua Project</SelectItem>
                        {#each projectOptions as project (project.id)}<SelectItem value={project.id}>{project.identifier} · {project.name}</SelectItem>{/each}
                    </SelectContent>
                </Select>
            </div>
        {/snippet}
    </PageHeader>

    <section aria-labelledby="analytics-summary-title">
        <div class="mb-3 flex items-end justify-between gap-4">
            <div><h2 id="analytics-summary-title" class="text-sm font-semibold">Kondisi pekerjaan</h2><p class="mt-1 text-xs text-muted-foreground">Snapshot saat ini dalam scope Unit aktif.</p></div>
            <span class="hidden text-xs text-muted-foreground sm:inline">{stats.tasks} Task · {stats.projects} Project</span>
        </div>
        <div class="grid gap-px overflow-hidden rounded-lg border border-border/80 bg-border/70 sm:grid-cols-2 xl:grid-cols-4">
            <div class="bg-card p-4 sm:p-5"><div class="flex items-center justify-between gap-3"><p class="text-xs font-medium text-muted-foreground">Tingkat selesai</p><ChartLine class="size-4 text-primary" aria-hidden="true" /></div><p class="mt-4 text-2xl font-semibold tracking-tight">{stats.completion_rate}%</p><p class="mt-1 text-xs text-muted-foreground">{stats.done_tasks} dari {stats.tasks} Task</p></div>
            <div class="bg-card p-4 sm:p-5"><div class="flex items-center justify-between gap-3"><p class="text-xs font-medium text-muted-foreground">Terlambat</p><WarningAlt class="size-4 text-amber-600 dark:text-amber-400" aria-hidden="true" /></div><p class="mt-4 text-2xl font-semibold tracking-tight">{stats.overdue_tasks}</p><p class="mt-1 text-xs text-muted-foreground">Task aktif melewati deadline</p></div>
            <div class="bg-card p-4 sm:p-5"><div class="flex items-center justify-between gap-3"><p class="text-xs font-medium text-muted-foreground">Blocked</p><Activity class="size-4 text-destructive" aria-hidden="true" /></div><p class="mt-4 text-2xl font-semibold tracking-tight">{stats.blocked_tasks}</p><p class="mt-1 text-xs text-muted-foreground">Task yang membutuhkan perhatian</p></div>
            <div class="bg-card p-4 sm:p-5"><div class="flex items-center justify-between gap-3"><p class="text-xs font-medium text-muted-foreground">Tanpa PIC</p><UserMultiple class="size-4 text-muted-foreground" aria-hidden="true" /></div><p class="mt-4 text-2xl font-semibold tracking-tight">{stats.without_assignee}</p><p class="mt-1 text-xs text-muted-foreground">Task aktif belum ditugaskan</p></div>
        </div>
    </section>

    {#if !insightReady}<section class="rounded-lg border border-amber-300/70 bg-amber-50/60 px-4 py-3 text-sm dark:border-amber-900/60 dark:bg-amber-950/20"><p class="font-medium">Insight tren belum diaktifkan</p><p class="mt-1 text-xs text-muted-foreground">Data saat ini: {dataQuality.weeks}/4 minggu · {dataQuality.relevant_events}/30 event · effort {dataQuality.effort_coverage}% · status event {dataQuality.status_event_coverage}%.</p></section>{/if}

    <section class="rounded-lg border border-border/80 bg-card" aria-labelledby="coordination-insight-title"><div class="border-b border-border/70 px-4 py-4 sm:px-5"><h2 id="coordination-insight-title" class="text-sm font-semibold">Sinyal koordinasi</h2><p class="mt-1 text-xs text-muted-foreground">Ringkasan untuk menentukan percakapan dan bantuan berikutnya, bukan skor performa.</p></div><div class="grid gap-px bg-border/70 sm:grid-cols-2"><div class="bg-card p-4"><p class="text-xs text-muted-foreground">Orang perlu dukungan</p><p class="mt-2 text-xl font-semibold">{coordinationSignals.members_needing_support}</p><p class="mt-1 text-xs text-muted-foreground">Task terlambat atau blocker aktif</p></div><div class="bg-card p-4"><p class="text-xs text-muted-foreground">Melebihi kapasitas</p><p class="mt-2 text-xl font-semibold">{coordinationSignals.members_over_capacity}</p><p class="mt-1 text-xs text-muted-foreground">Planned points di atas kapasitas</p></div></div></section>

    <div class="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,1.5fr)_minmax(18rem,0.8fr)]">
        <section class="min-w-0 rounded-lg border border-border/80 bg-card" aria-labelledby="trend-title">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border/70 px-4 py-4 sm:px-5"><div><h2 id="trend-title" class="text-sm font-semibold">Tren pekerjaan</h2><p class="mt-1 text-xs text-muted-foreground">Task dibuat dibandingkan dengan Task selesai.</p></div><div class="flex items-center gap-3 text-[11px] text-muted-foreground"><span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-primary"></span>Dibuat</span><span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-emerald-500"></span>Selesai</span></div></div>
            {#if stats.tasks === 0}<div class="flex min-h-56 items-center justify-center px-6 text-center"><div><ChartLine class="mx-auto size-6 text-muted-foreground/60" aria-hidden="true" /><p class="mt-3 text-sm font-medium">Belum ada data pekerjaan</p><p class="mt-1 text-xs text-muted-foreground">Tambahkan Task untuk mulai melihat tren.</p></div></div>{:else}<div class="px-4 pb-4 pt-5 sm:px-5"><div class="relative h-56"><div class="pointer-events-none absolute inset-0 flex flex-col justify-between text-[10px] text-muted-foreground/70"><span>{maxTrendValue}</span><span>{Math.round(maxTrendValue / 2)}</span><span>0</span></div><svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-x-7 inset-y-1 h-[calc(100%-0.25rem)] w-[calc(100%-1.75rem)] overflow-visible" role="img" aria-label="Tren Task dibuat dan selesai"><line x1="0" y1="14" x2="100" y2="14" class="stroke-border/70" stroke-width="0.35" /><line x1="0" y1="55" x2="100" y2="55" class="stroke-border/70" stroke-width="0.35" /><line x1="0" y1="96" x2="100" y2="96" class="stroke-border/70" stroke-width="0.35" />{#if trend.length > 1}<polyline points={trend.map((item, index) => `${trendX(index)},${trendY(item.created)}`).join(' ')} fill="none" class="stroke-primary" stroke-width="1.7" vector-effect="non-scaling-stroke" /> <polyline points={trend.map((item, index) => `${trendX(index)},${trendY(item.completed)}`).join(' ')} fill="none" class="stroke-emerald-500" stroke-width="1.7" vector-effect="non-scaling-stroke" />{/if}</svg><div class="absolute inset-x-7 bottom-0 top-1 flex justify-between text-[10px] text-muted-foreground"><span>{trend[0]?.label}</span><span>{trend[Math.floor(trend.length / 2)]?.label}</span><span>{trend.at(-1)?.label}</span></div></div></div>{/if}
        </section>

        <section class="rounded-lg border border-border/80 bg-card" aria-labelledby="status-title">
            <div class="border-b border-border/70 px-4 py-4 sm:px-5"><h2 id="status-title" class="text-sm font-semibold">Distribusi status</h2><p class="mt-1 text-xs text-muted-foreground">{stats.tasks} Task dalam scope ini.</p></div>
            {#if statusEntries.length === 0}<div class="px-5 py-10 text-sm text-muted-foreground">Belum ada Task pada filter ini.</div>{:else}<div class="flex flex-col items-center gap-4 px-3 py-5 sm:px-5"><div class="relative w-full max-w-[25rem]"><svg viewBox="0 0 300 260" class="h-auto w-full overflow-visible" role="img" aria-label="Distribusi status Task"><circle cx={chartCenter.x} cy={chartCenter.y} r={chartRadius} fill="none" stroke="currentColor" stroke-width="22" class="text-muted/70" />{#each statusEntries as [status, item], index}{@const percentage = (item.count / statusTotal) * 100}{@const dashLength = Math.max((percentage / 100) * chartCircumference - chartGap, 0)}{@const label = statusLabelPosition(index)}<g role="button" tabindex="0" aria-label={`${item.label}: ${statusPercentage(item.count)}%`} class="transition-opacity duration-150 {activeStatus && activeStatus !== status ? 'opacity-35' : 'opacity-100'}" onmouseenter={() => activeStatus = status} onmouseleave={() => activeStatus = null} onfocus={() => activeStatus = status} onblur={() => activeStatus = null}><circle cx={chartCenter.x} cy={chartCenter.y} r={chartRadius} fill="none" stroke={statusColor(status)} stroke-width="22" stroke-linecap="round" stroke-dasharray={`${dashLength} ${chartCircumference - dashLength}`} stroke-dashoffset={statusOffset(index)} /><text x={label.x} y={label.y} text-anchor={label.x < chartCenter.x - 8 ? 'end' : label.x > chartCenter.x + 8 ? 'start' : 'middle'} dominant-baseline="middle" class="fill-foreground text-[11px] font-semibold">{statusPercentage(item.count)}%</text></g>{/each}<g class="pointer-events-none"><rect x="101" y="94" width="98" height="30" rx="15" class="fill-muted/70 stroke-border" stroke-width="0.8" /><text x="150" y="113" text-anchor="middle" class="fill-foreground text-[16px] font-semibold">{stats.completion_rate}%</text><text x="150" y="141" text-anchor="middle" class="fill-muted-foreground text-[11px]">Task selesai</text><text x="150" y="160" text-anchor="middle" class="fill-foreground text-[14px] font-medium">{stats.done_tasks} dari {statusTotal}</text></g></svg></div><div class="grid w-full grid-cols-1 gap-x-5 gap-y-3 rounded-xl border border-border/70 bg-muted/15 px-4 py-4 sm:grid-cols-2">{#each statusEntries as [status, item]}<div class="flex min-w-0 items-center gap-2 text-xs"><span class="size-2.5 shrink-0 rounded-full" style={`background-color: ${statusColor(status)}`}></span><span class="min-w-0 truncate text-muted-foreground">{item.label}</span><span class="ml-auto shrink-0 font-medium text-foreground">{statusPercentage(item.count)}%</span></div>{/each}</div></div>{/if}
        </section>
    </div>

    <section class="rounded-lg border border-border/80 bg-card" aria-labelledby="attention-title">
        <div class="flex items-start justify-between gap-3 border-b border-border/70 px-4 py-4 sm:px-5"><div><h2 id="attention-title" class="text-sm font-semibold">Perlu perhatian</h2><p class="mt-1 text-xs text-muted-foreground">Project dengan Task terlambat, Blocked, atau belum memiliki PIC.</p></div><WarningAlt class="size-4 text-muted-foreground" aria-hidden="true" /></div>
        {#if attentionProjects.length === 0}<div class="flex items-center gap-3 px-4 py-8 text-sm text-muted-foreground sm:px-5"><span class="flex size-7 items-center justify-center rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">✓</span><span>Tidak ada Project yang perlu perhatian saat ini.</span></div>{:else}<div class="divide-y divide-border/70">{#each attentionProjects as project (project.id)}<Link href={projectUrl(project)} class="group flex min-w-0 items-center justify-between gap-4 px-4 py-4 transition-colors hover:bg-accent/35 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring sm:px-5"><div class="min-w-0"><div class="flex min-w-0 items-center gap-2"><span class="font-mono text-[11px] text-muted-foreground">{project.identifier}</span><span class="truncate text-sm font-medium">{project.name}</span></div><p class="mt-1 text-xs text-muted-foreground">{project.done_tasks}/{project.tasks} selesai · {project.overdue_tasks} terlambat · {project.blocked_tasks} Blocked · {project.without_assignee} tanpa PIC</p></div><ArrowRight class="size-4 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5" aria-hidden="true" /></Link>{/each}</div>{/if}
    </section>

    <section class="rounded-lg border border-border/80 bg-card" aria-labelledby="team-attention-title">
        <div class="flex items-start justify-between gap-3 border-b border-border/70 px-4 py-4 sm:px-5"><div><h2 id="team-attention-title" class="text-sm font-semibold">Perlu dukungan tim</h2><p class="mt-1 text-xs text-muted-foreground">Sinyal koordinasi dari Task terlambat dan blocker aktif.</p></div><UserMultiple class="size-4 text-muted-foreground" aria-hidden="true" /></div>
        {#if teamAttention.length === 0}<p class="px-4 py-8 text-sm text-muted-foreground sm:px-5">Belum ada anggota di Unit ini.</p>{:else}<div class="divide-y divide-border/70">{#each teamAttention as member (member.id)}<div class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5"><div><Link href={memberUrl(member)} class="focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"><PersonChip user={member} /></Link><p class="mt-1 text-xs text-muted-foreground">{member.active_tasks} aktif · {member.overdue_tasks} terlambat · {member.active_blockers} blocker</p></div></div>{/each}</div>{/if}
    </section>

    <section class="rounded-lg border border-border/80 bg-card" aria-labelledby="workload-title">
        <div class="flex items-start justify-between gap-3 border-b border-border/70 px-4 py-4 sm:px-5"><div><h2 id="workload-title" class="text-sm font-semibold">Beban kerja minggu ini</h2><p class="mt-1 text-xs text-muted-foreground">Planned effort membantu Unit Lead melihat kapasitas sebelum melakukan redistribusi.</p></div><Activity class="size-4 text-muted-foreground" aria-hidden="true" /></div>
        {#if teamAttention.length === 0}<p class="px-4 py-8 text-sm text-muted-foreground sm:px-5">Belum ada anggota di Unit ini.</p>{:else}<div class="divide-y divide-border/70">{#each teamAttention as member (member.id)}<div class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5"><div><PersonChip user={member} /><p class="mt-1 text-xs text-muted-foreground">{member.planned_points} planned pts · {member.active_points} active pts</p></div><div class="flex items-center gap-2 text-[11px]">{#if member.workload_data_complete && member.capacity_points !== null}<span class="rounded-full bg-muted px-2 py-1 text-muted-foreground">Kapasitas {member.capacity_points} pts</span><span class="rounded-full {member.planned_points > member.capacity_points ? 'bg-rose-500/10 text-rose-700 dark:text-rose-300' : 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'}">{member.planned_points > member.capacity_points ? 'Melebihi kapasitas' : 'Dalam kapasitas'}</span>{:else}<span class="rounded-full bg-muted px-2 py-1 text-muted-foreground">Lengkapi effort & kapasitas</span>{/if}</div></div>{/each}</div>{/if}
    </section>

    <section class="min-w-0 rounded-lg border border-border/80 bg-card" aria-labelledby="projects-title">
        <div class="flex items-start justify-between gap-3 border-b border-border/70 px-4 py-4 sm:px-5"><div><h2 id="projects-title" class="text-sm font-semibold">Progress per Project</h2><p class="mt-1 text-xs text-muted-foreground">Urutan dimulai dari Project yang paling membutuhkan perhatian.</p></div><FolderKanban class="size-4 text-muted-foreground" aria-hidden="true" /></div>
        {#if orderedProjects.length === 0}<div class="px-4 py-10 text-sm text-muted-foreground sm:px-5">Belum ada Project pada filter ini.</div>{:else}<div class="divide-y divide-border/70">{#each orderedProjects as project (project.id)}<Link href={projectUrl(project)} class="group block px-4 py-4 transition-colors hover:bg-accent/35 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring sm:px-5"><div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"><div class="min-w-0"><div class="flex min-w-0 items-center gap-2"><span class="font-mono text-[11px] text-muted-foreground">{project.identifier}</span><span class="truncate text-sm font-medium">{project.name}</span></div><p class="mt-1 text-xs text-muted-foreground">{project.done_tasks} dari {project.tasks} Task selesai</p></div><div class="flex shrink-0 items-center gap-3 text-xs text-muted-foreground"><span class="font-medium text-foreground">{completion(project)}%</span>{#if project.overdue_tasks > 0}<span class="text-amber-600 dark:text-amber-400">{project.overdue_tasks} terlambat</span>{/if}{#if project.blocked_tasks > 0}<span class="text-destructive">{project.blocked_tasks} Blocked</span>{/if}</div></div><div class="mt-3 h-1.5 overflow-hidden rounded-full bg-muted" aria-label={`${completion(project)}% selesai`}><div class="h-full rounded-full bg-primary transition-[width]" style={`width: ${completion(project)}%`}></div></div></Link>{/each}</div>{/if}
    </section>

    <section class="rounded-lg border border-border/80 bg-card" aria-labelledby="activity-title">
        <div class="flex items-start justify-between gap-3 border-b border-border/70 px-4 py-4 sm:px-5"><div><h2 id="activity-title" class="text-sm font-semibold">Aktivitas terbaru</h2><p class="mt-1 text-xs text-muted-foreground">Perubahan terakhir dalam workspace ini.</p></div><Activity class="size-4 text-muted-foreground" aria-hidden="true" /></div>
        {#if activities.length === 0}<div class="px-4 py-8 text-sm text-muted-foreground sm:px-5">Belum ada aktivitas terbaru.</div>{:else}<ol class="divide-y divide-border/70">{#each activities as activity (activity.id)}<li class="px-4 py-3 sm:px-5"><p class="text-sm">{activity.description ?? activity.action}</p><div class="mt-1 flex min-w-0 items-center gap-1.5 text-xs text-muted-foreground"><PersonChip user={activity.actor} size="size-4" emptyLabel="Sistem" class="min-w-0" /><span>· {formatDateTime(activity.created_at, workspaceTimezone)}</span></div></li>{/each}</ol>{/if}
    </section>
</div>
