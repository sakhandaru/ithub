<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = { breadcrumbs: [{ title: 'Dashboard saya', href: dashboard() }] };
</script>

<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import Activity from 'carbon-icons-svelte/lib/Activity.svelte';
    import ArrowRight from 'carbon-icons-svelte/lib/ArrowRight.svelte';
    import Calendar from 'carbon-icons-svelte/lib/Calendar.svelte';
    import FolderTree from 'carbon-icons-svelte/lib/FolderTree.svelte';
    import TaskIcon from 'carbon-icons-svelte/lib/Task.svelte';
    import WarningAlt from 'carbon-icons-svelte/lib/WarningAlt.svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import PersonChip from '@/components/PersonChip.svelte';
    import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
    import TaskController from '@/actions/App/Http/Controllers/TaskController';
    import DailyPlanController from '@/actions/App/Http/Controllers/DailyPlanController';
    import ProjectProgressSegments from '@/components/ProjectProgressSegments.svelte';
    import { toUrl } from '@/lib/utils';
    import { formatDate } from '@/lib/format-date';
    import { dashboardBreadcrumbs, globalHeaderLabels } from '@/lib/page-header';

    type Workspace = { id: string; name: string; timezone: string };
    type Unit = { id: string; name: string } | null;
    type Task = { id: string; identifier: string; title: string; workspace_id: string; project_id: string; project_name?: string; project_identifier?: string; status?: string; due_date?: string | null };
    type Project = { id: string; workspace_id: string; name: string; identifier: string; unit: string | null; tasks: number; done_tasks: number; active_tasks: number; overdue_tasks: number; blocked_tasks: number; attention: number; target_date?: string | null };
    type ActivityItem = { id: string; action: string; description: string; created_at: string | null; actor: { id: number; name: string } | null };
    type Stats = { my_tasks: number; overdue: number; blocked: number; active: number };
    type PlanItem = { id: string; task_id: string; identifier: string; title: string; status: string; status_label: string; assignee: { id: number; name: string } | null; due_date: string | null; project_id: string; project_name: string; project_identifier: string; workspace_id: string; category: string; state: string; position: number };
    type Recommendation = Task & { reasons: string[]; status_label: string };
    type DashboardTab = 'plan' | 'recommendations';
    type DashboardScrollState = { atTop: boolean; atBottom: boolean };

    let { workspace, unit, stats, projects, myTasks, overdueTasks, blockedTasks, focus, focusTasks, activities, planDate, dailyPlan, recommendations, scope = 'global', dashboardUrl = toUrl(dashboard()) }: { workspace: Workspace; unit: Unit; stats: Stats; projects: Project[]; myTasks: Task[]; overdueTasks: Task[]; blockedTasks: Task[]; focus: string | null; focusTasks: Task[]; activities: ActivityItem[]; planDate: string; dailyPlan: PlanItem[]; recommendations: Recommendation[]; scope?: 'global' | 'unit'; dashboardUrl?: string } = $props();
    let activeDashboardTab = $state<DashboardTab>('plan');
    let dashboardScrollState = $state<DashboardScrollState>({ atTop: true, atBottom: false });

    const taskUrl = (task: Task): string => toUrl(TaskController.show({ workspace: task.workspace_id, project: task.project_id, task: task.id }));
    const projectUrl = (project: Project): string => toUrl(ProjectController.show({ workspace: project.workspace_id, project: project.id }));
    const projectsUrl = $derived(toUrl(ProjectController.index(workspace.id)));
    const createProjectUrl = $derived(toUrl(ProjectController.create(workspace.id)));
    const focusUrl = (value: string): string => `${dashboardUrl}${dashboardUrl.includes('?') ? '&' : '?'}focus=${encodeURIComponent(value)}`;
    const focusLabels: Record<string, string> = { my_tasks: 'Task saya', overdue: 'Task terlambat', blocked: 'Task terblokir' };
    const activityTime = (value: string | null): string => formatDate(value, workspace.timezone);
    const completion = (project: Project): number => project.tasks > 0 ? Math.round((project.done_tasks / project.tasks) * 100) : 0;
    const hasAttention = (project: Project): boolean => project.overdue_tasks > 0 || project.blocked_tasks > 0;
    const productivityStats = $derived.by(() => {
        const planned = dailyPlan.length;
        const done = dailyPlan.filter((item) => item.status === 'done').length;

        return {
            planned,
            completionRate: planned > 0 ? Math.round((done / planned) * 100) : 0,
        };
    });
    const productivityGaugeSegments = Array.from({ length: 31 }, (_, index) => {
        const angle = (180 - (index * 180) / 30) * (Math.PI / 180);
        const innerRadius = 3.35;
        const outerRadius = 4.05;

        return {
            innerX: 5 + innerRadius * Math.cos(angle),
            innerY: 5 - innerRadius * Math.sin(angle),
            outerX: 5 + outerRadius * Math.cos(angle),
            outerY: 5 - outerRadius * Math.sin(angle),
        };
    });
    const statusDot = (status: string): string => ({
        backlog: 'text-slate-500 dark:text-slate-400',
        in_progress: 'text-amber-600 dark:text-amber-400',
        review: 'text-violet-600 dark:text-violet-400',
        done: 'text-emerald-600 dark:text-emerald-400',
        blocked: 'text-rose-600 dark:text-rose-400',
        canceled: 'text-slate-500 dark:text-slate-400',
    }[status] ?? 'text-muted-foreground');
    const selectDashboardTab = (tab: DashboardTab): void => {
        activeDashboardTab = tab;
        dashboardScrollState = { atTop: true, atBottom: false };
    };
    const updateDashboardScrollState = (event: Event): void => {
        const element = event.currentTarget as HTMLElement;
        const remainingScroll = element.scrollHeight - element.clientHeight - element.scrollTop;

        dashboardScrollState = {
            atTop: element.scrollTop <= 1,
            atBottom: remainingScroll <= 1,
        };
    };
</script>

<AppHead title={scope === 'unit' ? 'Dashboard Unit' : 'Dashboard saya'} />

{#snippet dashboardTabs()}
    <div class="dashboard-tabs" role="tablist" aria-label="Agenda kerja">
        <button id="today-plan-tab" type="button" role="tab" aria-selected={activeDashboardTab === 'plan'} aria-controls="today-plan-panel" class="dashboard-tab" class:dashboard-tab-active={activeDashboardTab === 'plan'} onclick={() => { selectDashboardTab('plan'); }}>
            Rencana hari ini <span class="dashboard-tab-count">{dailyPlan.length}</span>
        </button>
        <button id="recommendations-tab" type="button" role="tab" aria-selected={activeDashboardTab === 'recommendations'} aria-controls="recommendations-panel" class="dashboard-tab" class:dashboard-tab-active={activeDashboardTab === 'recommendations'} onclick={() => { selectDashboardTab('recommendations'); }}>
            Rekomendasi <span class="dashboard-tab-count">{recommendations.length}</span>
        </button>
    </div>
{/snippet}

{#snippet planContent()}
    <div id="today-plan-panel" role="tabpanel" aria-labelledby="today-plan-tab" class="dashboard-scroll-panel" class:dashboard-scroll-fade-top={!dashboardScrollState.atTop} class:dashboard-scroll-fade-bottom={!dashboardScrollState.atBottom} onscroll={updateDashboardScrollState}>
        {#if dailyPlan.length === 0}
            <div class="global-empty"><p>Belum ada pekerjaan yang direncanakan.</p><span>Pilih Task dari rekomendasi untuk mulai membangun agenda.</span></div>
        {:else}
            <div class="dashboard-plan-list">
                {#each dailyPlan as item (item.id)}
                    <Link href={taskUrl({ id: item.task_id, identifier: item.identifier, title: item.title, workspace_id: item.workspace_id, project_id: item.project_id })} class="dashboard-plan-card dashboard-plan-row group rounded-lg border border-border bg-card px-3 py-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring">
                        <span class={`dashboard-plan-status inline-flex min-w-0 items-center gap-2 truncate text-xs font-medium ${statusDot(item.status)}`}>
                            <span class="flex size-5 shrink-0 items-center justify-center rounded-full border-2 border-current" aria-hidden="true"><span class="size-1.5 rounded-full bg-current"></span></span>
                            <span class="truncate">{item.status_label}</span>
                        </span>
                        <span class="dashboard-plan-identifier font-mono text-xs text-muted-foreground">{item.identifier}</span>
                        <span class="dashboard-plan-title min-w-0"><span class="block truncate text-sm font-medium">{item.title}</span><span class="mt-0.5 block truncate text-xs text-muted-foreground">{item.project_name}</span></span>
                        <span class="dashboard-plan-meta col-span-2 flex min-w-0 items-center gap-1.5 text-xs text-muted-foreground sm:col-span-1 sm:col-start-4"><PersonChip user={item.assignee} size="size-4" emptyLabel="Belum ada PIC" /><span class="shrink-0">· {item.due_date ?? 'Tanpa deadline'}</span></span>
                    </Link>
                {/each}
            </div>
        {/if}

    </div>
{/snippet}

{#snippet recommendationsContent()}
    <div id="recommendations-panel" role="tabpanel" aria-labelledby="recommendations-tab" class="dashboard-recommendation-panel dashboard-scroll-panel" class:dashboard-scroll-fade-top={!dashboardScrollState.atTop} class:dashboard-scroll-fade-bottom={!dashboardScrollState.atBottom} onscroll={updateDashboardScrollState}>
        {#if recommendations.length === 0}
            <div class="global-empty"><p>Tidak ada rekomendasi kuat.</p><span>Semua pekerjaan Anda sudah punya rencana atau belum cukup mendesak.</span></div>
        {:else}
            <div class="dashboard-plan-list">
                {#each recommendations as recommendation (recommendation.id)}
                    <div class="dashboard-plan-card dashboard-plan-row group rounded-lg border border-border bg-card px-3 py-2">
                        <span class={`dashboard-plan-status inline-flex min-w-0 items-center gap-2 truncate text-xs font-medium ${statusDot(recommendation.status ?? '')}`}>
                            <span class="flex size-5 shrink-0 items-center justify-center rounded-full border-2 border-current" aria-hidden="true"><span class="size-1.5 rounded-full bg-current"></span></span>
                            <span class="truncate">{recommendation.status_label}</span>
                        </span>
                        <span class="dashboard-plan-identifier font-mono text-xs text-muted-foreground">{recommendation.identifier}</span>
                        <Link href={taskUrl(recommendation)} class="dashboard-plan-title min-w-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"><span class="block truncate text-sm font-medium">{recommendation.title}</span><span class="mt-0.5 block truncate text-xs text-muted-foreground">{recommendation.project_name}</span><span class="dashboard-plan-reason">{recommendation.reasons.join(' · ')}</span></Link>
                        <div class="dashboard-plan-meta col-span-2 flex min-w-0 items-center justify-between gap-3 text-xs text-muted-foreground sm:col-span-1 sm:col-start-4"><span class="truncate">Anda · {recommendation.due_date ?? 'Tanpa deadline'}</span><Form {...DailyPlanController.store.form()} class="shrink-0"><input type="hidden" name="plan_date" value={planDate} /><input type="hidden" name="task_id" value={recommendation.id} /><input type="hidden" name="category" value="focus" /><button type="submit" class="global-plan-button">Rencanakan</button></Form></div>
                    </div>
                {/each}
            </div>
        {/if}
    </div>
{/snippet}

{#snippet productivityContent()}
    <div class="dashboard-productivity">
        <div class="dashboard-productivity-score">
            <div class="dashboard-productivity-gauge" role="img" aria-label={`Skor produktivitas hari ini ${productivityStats.completionRate} dari 100`}>
                <svg viewBox="0 0 10 6" aria-hidden="true">
                    {#each productivityGaugeSegments as segment, index}
                        <line x1={segment.innerX} y1={segment.innerY} x2={segment.outerX} y2={segment.outerY} class:index-active={index <= Math.round((productivityStats.completionRate / 100) * (productivityGaugeSegments.length - 1))} />
                    {/each}
                </svg>
                <div class="dashboard-productivity-gauge-value"><strong>{productivityStats.completionRate}</strong><span>/ 100</span></div>
                <div class="dashboard-productivity-gauge-scale" aria-hidden="true"><span>0</span><span>100</span></div>
            </div>
        </div>
        <div class="dashboard-productivity-heading"><h2 id="productivity-title" class="global-panel-title">Produktivitas hari ini</h2><p class="global-panel-description">Skor berdasarkan progres rencana kerja Anda. Nilai 100 berarti seluruh rencana hari ini selesai.</p></div>
    </div>
{/snippet}

{#if scope === 'unit'}
    <div class="unit-dashboard-cardless mx-auto flex w-full max-w-7xl min-w-0 flex-col gap-6 px-4 py-5 sm:px-6 lg:gap-8 lg:px-8">
        <PageHeader breadcrumbs={dashboardBreadcrumbs(unit?.name ?? globalHeaderLabels.unit, true, unit?.id)}>
            {#snippet actions()}
            {/snippet}
        </PageHeader>

        <div class="dashboard-agenda-grid" aria-label="Agenda dan produktivitas hari ini">
            <section class="dashboard-productivity-panel" aria-labelledby="productivity-title">
                {@render productivityContent()}
            </section>
            <section class="dashboard-work-queue pb-6" aria-label="Agenda kerja">
                {@render dashboardTabs()}
                {#if activeDashboardTab === 'plan'}
                    {@render planContent()}
                {:else}
                    {@render recommendationsContent()}
                {/if}
            </section>
        </div>

        <section class="flex flex-col gap-4 border-b border-border/70 pb-6 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0"><p class="text-xs font-medium text-muted-foreground">Ruang kerja Unit</p><h1 class="mt-1 text-2xl font-semibold tracking-tight">{unit?.name ?? globalHeaderLabels.unit}</h1><p class="mt-2 max-w-2xl text-sm text-muted-foreground">Ringkasan pekerjaan dan fokus kerja Anda hari ini.</p></div>
            <div class="flex shrink-0 flex-wrap gap-2"><Link href={createProjectUrl} class="inline-flex min-h-9 items-center justify-center rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground shadow-xs transition-colors hover:bg-primary/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">Buat Project</Link><Link href={projectsUrl} class="inline-flex min-h-9 items-center justify-center rounded-md border border-border/80 bg-card px-3 text-sm font-medium transition-colors hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">Lihat Projects</Link></div>
        </section>

        <section aria-labelledby="focus-title"><div class="mb-3"><h2 id="focus-title" class="text-sm font-semibold">Fokus Anda</h2><p class="mt-1 text-xs text-muted-foreground">Pekerjaan yang perlu Anda lihat atau tindak lanjuti.</p></div><div class="grid gap-px overflow-hidden rounded-lg border border-border/80 bg-border/70 sm:grid-cols-2 xl:grid-cols-4"><Link href={focusUrl('my_tasks')} class="bg-card p-4 transition-colors hover:bg-accent/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring"><div class="flex items-center justify-between"><span class="text-xs font-medium text-muted-foreground">Task saya</span><TaskIcon class="size-4 text-primary" aria-hidden="true" /></div><p class="mt-4 text-2xl font-semibold tracking-tight">{stats.my_tasks}</p><p class="mt-1 text-xs text-muted-foreground">Task aktif ditugaskan kepada Anda</p></Link><Link href={focusUrl('overdue')} class="bg-card p-4 transition-colors hover:bg-accent/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring"><div class="flex items-center justify-between"><span class="text-xs font-medium text-muted-foreground">Terlambat</span><WarningAlt class="size-4 text-amber-600 dark:text-amber-400" aria-hidden="true" /></div><p class="mt-4 text-2xl font-semibold tracking-tight">{stats.overdue}</p><p class="mt-1 text-xs text-muted-foreground">Task melewati deadline</p></Link><Link href={focusUrl('blocked')} class="bg-card p-4 transition-colors hover:bg-accent/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring"><div class="flex items-center justify-between"><span class="text-xs font-medium text-muted-foreground">Blocked</span><Activity class="size-4 text-destructive" aria-hidden="true" /></div><p class="mt-4 text-2xl font-semibold tracking-tight">{stats.blocked}</p><p class="mt-4 text-xs text-muted-foreground">Task dengan hambatan aktif</p></Link><Link href={focusUrl('my_tasks')} class="bg-card p-4 transition-colors hover:bg-accent/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring"><div class="flex items-center justify-between"><span class="text-xs font-medium text-muted-foreground">Task aktif</span><FolderTree class="size-4 text-muted-foreground" aria-hidden="true" /></div><p class="mt-4 text-2xl font-semibold tracking-tight">{stats.active}</p><p class="mt-1 text-xs text-muted-foreground">Seluruh pekerjaan aktif di Unit</p></Link></div></section>

        {#if focus}<section class="rounded-lg border border-border/80 bg-card"><div class="flex items-start justify-between gap-3 border-b border-border/70 px-4 py-4 sm:px-5"><div><h2 class="text-sm font-semibold">{focusLabels[focus]}</h2><p class="mt-1 text-xs text-muted-foreground">Daftar Task sesuai fokus yang dipilih.</p></div><Link href={dashboardUrl} class="text-xs text-muted-foreground hover:text-foreground hover:underline">Reset fokus</Link></div>{#if focusTasks.length === 0}<p class="px-4 py-8 text-sm text-muted-foreground sm:px-5">Tidak ada Task pada fokus ini.</p>{:else}<div class="divide-y divide-border/70">{#each focusTasks as task (task.id)}<Link href={taskUrl(task)} class="flex min-w-0 items-center justify-between gap-4 px-4 py-3 transition-colors hover:bg-accent/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring sm:px-5"><div class="min-w-0"><p class="font-mono text-[11px] text-muted-foreground">{task.identifier} · {task.project_name}</p><p class="mt-1 truncate text-sm font-medium">{task.title}</p></div><span class="shrink-0 text-xs text-muted-foreground">{task.due_date ?? 'Tanpa deadline'}</span></Link>{/each}</div>{/if}</section>{/if}

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1.1fr)_minmax(22rem,0.9fr)]">
            <section class="min-w-0 rounded-lg border border-border/80 bg-card" aria-labelledby="my-tasks-title"><div class="flex items-start justify-between gap-3 border-b border-border/70 px-4 py-4 sm:px-5"><div><h2 id="my-tasks-title" class="text-sm font-semibold">Task saya</h2><p class="mt-1 text-xs text-muted-foreground">Prioritas pekerjaan yang menjadi tanggung jawab Anda.</p></div><Link href={focusUrl('my_tasks')} class="text-xs text-muted-foreground hover:text-foreground hover:underline">Lihat semua</Link></div>{#if myTasks.length === 0}<div class="px-4 py-10 text-sm text-muted-foreground sm:px-5">Belum ada Task aktif yang ditugaskan kepada Anda.</div>{:else}<div class="divide-y divide-border/70">{#each myTasks.slice(0, 6) as task (task.id)}<Link href={taskUrl(task)} class="block px-4 py-4 transition-colors hover:bg-accent/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring sm:px-5"><div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="font-mono text-[11px] text-muted-foreground">{task.identifier} · {task.project_name}</p><p class="mt-1 truncate text-sm font-medium">{task.title}</p></div><span class="shrink-0 text-xs {task.due_date && task.due_date < new Date().toISOString().slice(0, 10) ? 'text-destructive' : 'text-muted-foreground'}">{task.due_date ? `Deadline ${task.due_date}` : 'Tanpa deadline'}</span></div></Link>{/each}</div>{/if}</section>

            <section class="min-w-0 rounded-lg border border-border/80 bg-card" aria-labelledby="attention-title"><div class="flex items-start justify-between gap-3 border-b border-border/70 px-4 py-4 sm:px-5"><div><h2 id="attention-title" class="text-sm font-semibold">Perlu perhatian</h2><p class="mt-1 text-xs text-muted-foreground">Project yang memiliki risiko pekerjaan.</p></div><WarningAlt class="size-4 text-muted-foreground" aria-hidden="true" /></div>{#if projects.filter(hasAttention).length === 0}<div class="flex items-center gap-3 px-4 py-10 text-sm text-muted-foreground sm:px-5"><span class="flex size-7 items-center justify-center rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">✓</span>Tidak ada Project yang perlu perhatian.</div>{:else}<div class="divide-y divide-border/70">{#each projects.filter(hasAttention).slice(0, 5) as project (project.id)}<Link href={projectUrl(project)} class="group block px-4 py-4 transition-colors hover:bg-accent/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring sm:px-5"><div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="font-mono text-[11px] text-muted-foreground">{project.identifier}</p><p class="mt-1 truncate text-sm font-medium">{project.name}</p><p class="mt-1 text-xs text-muted-foreground">{project.overdue_tasks} terlambat · {project.blocked_tasks} Blocked</p></div><ArrowRight class="mt-1 size-4 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5" aria-hidden="true" /></div></Link>{/each}</div>{/if}</section>
        </div>

        <section class="min-w-0 rounded-lg border border-border/80 bg-card" aria-labelledby="active-projects-title"><div class="flex items-start justify-between gap-3 border-b border-border/70 px-4 py-4 sm:px-5"><div><h2 id="active-projects-title" class="text-sm font-semibold">Project aktif</h2><p class="mt-1 text-xs text-muted-foreground">Progress pekerjaan yang sedang berjalan di Unit.</p></div><Link href={projectsUrl} class="text-xs text-muted-foreground hover:text-foreground hover:underline">Lihat semua</Link></div>{#if projects.length === 0}<div class="px-4 py-10 text-sm text-muted-foreground sm:px-5">Unit ini belum memiliki Project aktif.</div>{:else}<div class="divide-y divide-border/70">{#each projects.slice(0, 6) as project (project.id)}<Link href={projectUrl(project)} class="group block px-4 py-4 transition-colors hover:bg-accent/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring sm:px-5"><div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"><div class="min-w-0"><div class="flex min-w-0 items-center gap-2"><span class="font-mono text-[11px] text-muted-foreground">{project.identifier}</span><span class="truncate text-sm font-medium">{project.name}</span></div><p class="mt-1 text-xs text-muted-foreground">{project.done_tasks} dari {project.tasks} Task selesai · {project.active_tasks} aktif</p></div><div class="flex shrink-0 items-center gap-2 text-xs text-muted-foreground">{#if project.target_date}<span class="hidden items-center gap-1 sm:flex"><Calendar class="size-3.5" aria-hidden="true" />{project.target_date}</span>{/if}<span class="font-medium text-foreground">{completion(project)}%</span></div></div><div class="mt-3 h-1.5 overflow-hidden rounded-full bg-muted"><div class="h-full rounded-full bg-primary transition-[width]" style={`width: ${completion(project)}%`}></div></div></Link>{/each}</div>{/if}</section>

        <section class="rounded-lg border border-border/80 bg-card" aria-labelledby="activity-title"><div class="flex items-start justify-between gap-3 border-b border-border/70 px-4 py-4 sm:px-5"><div><h2 id="activity-title" class="text-sm font-semibold">Aktivitas terbaru</h2><p class="mt-1 text-xs text-muted-foreground">Perubahan terakhir di Unit ini.</p></div><Activity class="size-4 text-muted-foreground" aria-hidden="true" /></div>{#if activities.length === 0}<div class="px-4 py-8 text-sm text-muted-foreground sm:px-5">Belum ada aktivitas terbaru.</div>{:else}<ol class="divide-y divide-border/70">{#each activities.slice(0, 5) as activity (activity.id)}<li class="px-4 py-3 sm:px-5"><p class="text-sm">{activity.description}</p><div class="mt-1 flex min-w-0 items-center gap-1.5 text-xs text-muted-foreground"><PersonChip user={activity.actor} size="size-4" emptyLabel="Sistem" class="min-w-0" /><span>· {activityTime(activity.created_at)}</span></div></li>{/each}</ol>{/if}</section>
    </div>
{:else}
    <div class="global-dashboard global-dashboard-shell mx-auto flex w-full max-w-7xl min-w-0 flex-col gap-6 px-4 py-5 sm:px-6 lg:gap-8 lg:px-8">
        <PageHeader breadcrumbs={dashboardBreadcrumbs(globalHeaderLabels.allUnits, false)}>
            {#snippet actions()}
            {/snippet}
        </PageHeader>
        <section class="global-stats grid grid-cols-2 gap-x-6 gap-y-6 border-b border-border/70 pb-6 sm:grid-cols-4" aria-label="Ringkasan pekerjaan">
            <Link href={focusUrl('my_tasks')} aria-current={focus === 'my_tasks' ? 'page' : undefined} class="global-stat-card group min-w-0 rounded-md p-2 transition-colors hover:bg-accent/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"><span class="global-stat-label flex items-center gap-2"><TaskIcon class="size-4 text-muted-foreground" aria-hidden="true" />Task saya</span><span class="global-stat-value mt-3">{stats.my_tasks}</span><span class="global-stat-meta">Perlu Anda kerjakan</span></Link>
            <Link href={focusUrl('overdue')} aria-current={focus === 'overdue' ? 'page' : undefined} class="global-stat-card group min-w-0 rounded-md p-2 transition-colors hover:bg-accent/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"><span class="global-stat-label flex items-center gap-2"><WarningAlt class="size-4 text-amber-500" aria-hidden="true" />Terlambat</span><span class="global-stat-value mt-3">{stats.overdue}</span><span class="global-stat-meta">Melewati deadline</span></Link>
            <Link href={focusUrl('blocked')} aria-current={focus === 'blocked' ? 'page' : undefined} class="global-stat-card group min-w-0 rounded-md p-2 transition-colors hover:bg-accent/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"><span class="global-stat-label flex items-center gap-2"><Activity class="size-4 text-rose-500" aria-hidden="true" />Terblokir</span><span class="global-stat-value mt-3">{stats.blocked}</span><span class="global-stat-meta">Butuh keputusan</span></Link>
            <div class="global-stat-card min-w-0 rounded-md p-2"><span class="global-stat-label flex items-center gap-2"><FolderTree class="size-4 text-muted-foreground" aria-hidden="true" />Task aktif</span><span class="global-stat-value mt-3">{stats.active}</span><span class="global-stat-meta">Di seluruh Unit</span></div>
        </section>

        <div class="dashboard-agenda-grid" aria-label="Agenda dan produktivitas hari ini">
            <section class="dashboard-productivity-panel" aria-labelledby="productivity-title">
                {@render productivityContent()}
            </section>
            <section class="dashboard-work-queue pb-6" aria-label="Agenda kerja">
                {@render dashboardTabs()}
                {#if activeDashboardTab === 'plan'}
                    {@render planContent()}
                {:else}
                    {@render recommendationsContent()}
                {/if}
            </section>
        </div>

        {#if focus}
            <section class="global-panel global-section-rule border-b border-border/70 pb-6" aria-labelledby="active-focus-title"><div class="global-panel-heading"><div><h2 id="active-focus-title" class="global-panel-title">{focusLabels[focus]}</h2><p class="global-panel-description">Daftar Task sesuai fokus yang dipilih.</p></div><Link href={dashboardUrl} class="global-inline-link">Reset fokus</Link></div>{#if focusTasks.length === 0}<div class="global-empty"><p>Tidak ada Task pada fokus ini.</p></div>{:else}<div class="global-list">{#each focusTasks.slice(0, 8) as task (task.id)}<Link href={taskUrl(task)} class="global-list-row group"><div class="min-w-0"><p class="global-mono">{task.identifier} <span>·</span> {task.project_name}</p><p class="mt-1 truncate text-sm font-medium">{task.title}</p></div><span class="global-row-action">{task.due_date ?? 'Tanpa deadline'} <ArrowRight class="size-3.5 transition-transform group-hover:translate-x-0.5" aria-hidden="true" /></span></Link>{/each}</div>{/if}</section>
        {/if}

        <div class="global-summary-grid grid gap-6 border-b border-border/70 pb-6 lg:grid-cols-[minmax(0,1.1fr)_minmax(20rem,0.9fr)]">
            <section class="global-panel global-summary-panel" aria-labelledby="my-tasks-title"><div class="global-panel-heading global-summary-heading"><h2 id="my-tasks-title" class="global-panel-title">Task saya</h2><Link href={focusUrl('my_tasks')} class="global-inline-link">Lihat semua</Link></div>{#if myTasks.length === 0}<div class="global-empty global-summary-empty"><p>Belum ada Task aktif.</p><span>Task yang ditugaskan kepada Anda akan muncul di sini.</span></div>{:else}<div class="global-list global-summary-list" aria-label="Daftar Task saya">{#each myTasks.slice(0, 6) as task (task.id)}<Link href={taskUrl(task)} class="global-list-row global-summary-card group"><div class="global-summary-task-content"><span class={`global-summary-status inline-flex shrink-0 items-center ${statusDot(task.status ?? '')}`} aria-hidden="true"><span class="flex size-5 items-center justify-center rounded-full border-2 border-current"><span class="size-1.5 rounded-full bg-current"></span></span></span><div class="min-w-0"><p class="global-mono">{task.identifier} <span>·</span> {task.project_name}</p><p class="mt-1 truncate text-sm font-medium">{task.title}</p></div></div><span class="global-row-action">{task.due_date ? `Deadline ${task.due_date}` : 'Tanpa deadline'} <ArrowRight class="size-3.5 transition-transform group-hover:translate-x-0.5" aria-hidden="true" /></Link>{/each}</div>{/if}</section>
            <section class="global-panel global-summary-panel" aria-labelledby="attention-title"><div class="global-panel-heading global-summary-heading"><h2 id="attention-title" class="global-panel-title">Perlu perhatian</h2><WarningAlt class="size-5 text-amber-600 dark:text-amber-400" aria-hidden="true" /></div>{#if projects.filter(hasAttention).length === 0}<div class="global-empty global-summary-empty"><p>Tidak ada Project berisiko.</p><span>Semua Project berada dalam kondisi yang dapat dipantau.</span></div>{:else}<div class="global-list global-summary-list" aria-label="Daftar Project yang perlu perhatian">{#each projects.filter(hasAttention).slice(0, 5) as project (project.id)}<Link href={projectUrl(project)} class="global-project-row global-summary-card group"><div class="min-w-0"><p class="global-mono">{project.identifier}</p><p class="mt-1 truncate text-sm font-medium">{project.name}</p><p class="global-risk-meta"><span class="text-amber-700 dark:text-amber-300">{project.overdue_tasks} terlambat</span><span class="text-rose-700 dark:text-rose-300">{project.blocked_tasks} terblokir</span></p></div><ArrowRight class="size-4 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5" aria-hidden="true" /></Link>{/each}</div>{/if}</section>
        </div>

        <section class="global-panel global-portfolio-section border-b border-border/70 pb-6" aria-labelledby="projects-title"><div class="global-panel-heading global-summary-heading"><h2 id="projects-title" class="global-panel-title">Project aktif</h2><Link href={projectsUrl} class="global-inline-link">Lihat semua</Link></div>{#if projects.length === 0}<div class="global-empty"><p>Belum ada Project aktif.</p><span>Project yang dapat Anda akses akan muncul di sini.</span></div>{:else}<div class="global-project-list">{#each projects.slice(0, 6) as project (project.id)}<Link href={projectUrl(project)} class="global-project-row group"><div class="min-w-0 flex-1"><div class="flex min-w-0 items-center gap-2"><p class="global-mono shrink-0">{project.identifier}</p>{#if project.unit}<span class="truncate text-xs text-muted-foreground">{project.unit}</span>{/if}<span class="truncate text-sm font-medium">{project.name}</span></div><div class="mt-3 flex items-center gap-3"><ProjectProgressSegments completed={project.done_tasks} total={project.tasks} segments={90} /><span class="shrink-0 text-xs tabular-nums text-muted-foreground">{completion(project)}%</span></div><p class="mt-1 text-xs text-muted-foreground">{project.done_tasks} dari {project.tasks} Task selesai · {project.active_tasks} aktif</p></div><div class="flex shrink-0 items-center gap-3 text-xs text-muted-foreground">{#if project.target_date}<span class="hidden md:inline">Target {project.target_date}</span>{/if}<ArrowRight class="size-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" /></div></Link>{/each}</div>{/if}</section>

    </div>
{/if}

<style>
    :global(.unit-dashboard-cardless .rounded-lg.border.border-border\/80.bg-card) {
        border-color: transparent;
        border-radius: 0;
        background: transparent;
    }

    :global(.unit-dashboard-cardless > section.rounded-lg.border.border-border\/80.bg-card),
    :global(.unit-dashboard-cardless > div > section.rounded-lg.border.border-border\/80.bg-card) {
        border-bottom: 1px solid hsl(var(--border) / 0.6);
        padding-bottom: 1.25rem;
    }

    .global-dashboard {
        --dashboard-panel-padding: 0;
    }

    :global(.global-stat-card) {
        display: flex;
        min-width: 0;
        flex-direction: column;
        gap: 0.25rem;
        border-radius: 0.375rem;
        transition: background-color 160ms ease;
    }

    :global(.global-stat-card:hover) {
        background: hsl(var(--accent) / 0.32);
    }

    .global-stat-label,
    .global-stat-meta,
    .global-mono {
        color: hsl(var(--muted-foreground));
        font-size: 0.75rem;
        line-height: 1.25rem;
    }

    .global-stat-label {
        font-size: 1rem;
        font-weight: 400;
        letter-spacing: normal;
    }

    .global-stat-value {
        font-size: 1.5rem;
        font-weight: 650;
        letter-spacing: -0.04em;
        line-height: 1;
    }

    .global-stat-meta {
        color: hsl(var(--muted-foreground) / 0.85);
    }

    .global-panel {
        min-width: 0;
        overflow: visible;
    }

    .global-summary-grid {
        align-items: stretch;
    }

    .global-summary-panel {
        display: flex;
        min-height: 0;
        flex-direction: column;
    }

    .global-summary-panel .global-panel-heading {
        flex-shrink: 0;
    }

    .global-panel-featured {
        min-height: 0;
    }

    .global-panel-heading {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }

    .global-summary-heading {
        align-items: center;
    }

    .global-summary-heading .global-inline-link {
        padding-block: 0.25rem;
    }

    .global-plan-heading {
        margin-bottom: 0.75rem;
    }

    .dashboard-work-queue {
        min-width: 0;
    }

    .dashboard-tabs {
        display: flex;
        gap: 0.25rem;
        overflow-x: auto;
        margin-bottom: 1rem;
    }

    .dashboard-tab {
        display: inline-flex;
        min-height: 2.75rem;
        flex-shrink: 0;
        align-items: center;
        gap: 0.5rem;
        padding: 0 0.25rem 0.625rem;
        color: var(--muted-foreground);
        font-size: 0.8125rem;
        font-weight: 550;
        white-space: nowrap;
        transition: border-color 160ms ease, color 160ms ease;
    }

    .dashboard-agenda-grid {
        display: grid;
        min-width: 0;
        gap: 1.5rem;
        align-items: stretch;
    }

    .dashboard-productivity-panel {
        min-width: 0;
    }

    .dashboard-productivity-heading {
        margin-top: 1rem;
        padding-top: 1rem;
    }

    .dashboard-productivity-heading .global-panel-title {
        font-size: 0.9375rem;
        font-weight: 600;
    }

    .dashboard-productivity-heading .global-panel-description {
        max-width: 22rem;
        font-size: 0.75rem;
        line-height: 1.25rem;
    }

    @media (min-width: 1024px) {
        .dashboard-agenda-grid {
            grid-template-columns: minmax(0, 1.55fr) minmax(18rem, 0.75fr);
        }

        .dashboard-work-queue {
            display: flex;
            min-height: 0;
            height: clamp(17rem, 36vh, 20rem);
            flex-direction: column;
            grid-column: 1;
            grid-row: 1;
        }

        .dashboard-productivity-panel {
            height: clamp(17rem, 36vh, 20rem);
            grid-column: 2;
            grid-row: 1;
        }

        .dashboard-work-queue > [role='tabpanel'] {
            min-height: 0;
            overflow-y: auto;
            scrollbar-gutter: stable;
            padding-bottom: 1.5rem;
        }

        .dashboard-scroll-panel.dashboard-scroll-fade-top {
            -webkit-mask-image: linear-gradient(to bottom, transparent 0%, #000 2rem, #000 100%);
            mask-image: linear-gradient(to bottom, transparent 0%, #000 2rem, #000 100%);
        }

        .dashboard-scroll-panel.dashboard-scroll-fade-bottom {
            -webkit-mask-image: linear-gradient(to bottom, #000 0%, #000 calc(100% - 2rem), transparent 100%);
            mask-image: linear-gradient(to bottom, #000 0%, #000 calc(100% - 2rem), transparent 100%);
        }

        .dashboard-scroll-panel.dashboard-scroll-fade-top.dashboard-scroll-fade-bottom {
            -webkit-mask-image: linear-gradient(to bottom, transparent 0%, #000 2rem, #000 calc(100% - 2rem), transparent 100%);
            mask-image: linear-gradient(to bottom, transparent 0%, #000 2rem, #000 calc(100% - 2rem), transparent 100%);
        }
    }

    .dashboard-tab:hover,
    .dashboard-tab-active {
        color: var(--foreground);
    }

    .dashboard-tab-active {
        font-weight: 650;
    }

    .dashboard-tab:focus-visible,
    .global-plan-button:focus-visible {
        outline: 2px solid var(--ring);
        outline-offset: 2px;
    }

    .dashboard-tab-count {
        color: var(--muted-foreground);
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.6875rem;
        font-variant-numeric: tabular-nums;
    }

    :global(.dashboard-plan-list) {
        display: grid;
        gap: 0.25rem;
    }

    :global(.dashboard-plan-row) {
        display: grid;
        min-width: 0;
        min-height: 3.5rem;
        align-items: center;
        grid-template-columns: auto minmax(0, 1fr);
        gap: 0.375rem;
        transition: background-color 160ms ease;
    }

    :global(.dashboard-plan-row:hover) {
        background: color-mix(in oklab, var(--accent) 70%, var(--card));
    }

    :global(.dashboard-plan-status),
    :global(.dashboard-plan-identifier),
    :global(.dashboard-plan-title),
    :global(.dashboard-plan-meta) {
        min-width: 0;
    }

    :global(.dashboard-plan-meta) {
        grid-column: 1 / -1;
    }

    .dashboard-plan-reason {
        display: block;
        overflow: hidden;
        margin-top: 0.25rem;
        color: var(--muted-foreground);
        font-size: 0.6875rem;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .dashboard-recommendation-panel {
        display: grid;
        gap: 0.75rem;
    }

    .global-plan-button {
        display: inline-flex;
        min-width: 5rem;
        min-height: 2rem;
        align-items: center;
        justify-content: center;
        border: 1px solid var(--border);
        border-radius: 0.375rem;
        padding: 0 0.5rem;
        background: color-mix(in oklab, var(--primary) 7%, var(--card));
        color: var(--foreground);
        font-size: 0.6875rem;
        font-weight: 600;
        transition: background-color 160ms ease, border-color 160ms ease;
    }

    .global-plan-button:hover {
        border-color: color-mix(in oklab, var(--primary) 45%, var(--border));
        background: color-mix(in oklab, var(--primary) 14%, var(--card));
    }

    .dashboard-productivity {
        display: grid;
        gap: 1rem;
    }

    .dashboard-productivity-score {
        display: grid;
        place-items: center;
    }

    .dashboard-productivity-gauge {
        position: relative;
        width: min(100%, 18rem);
        padding: 0 0.75rem;
    }

    .dashboard-productivity-gauge svg {
        display: block;
        width: 100%;
        height: auto;
        overflow: visible;
    }

    .dashboard-productivity-gauge line {
        stroke: var(--muted);
        stroke-width: 0.18;
        stroke-linecap: round;
        transition: stroke 160ms ease;
    }

    .dashboard-productivity-gauge line.index-active {
        stroke: var(--primary);
    }

    .dashboard-productivity-gauge-value {
        position: absolute;
        top: 57%;
        left: 50%;
        display: flex;
        align-items: baseline;
        gap: 0.25rem;
        transform: translate(-50%, -50%);
        color: var(--foreground);
        white-space: nowrap;
    }

    .dashboard-productivity-gauge-value strong {
        font-size: 2.25rem;
        font-weight: 650;
        letter-spacing: -0.06em;
        line-height: 1;
    }

    .dashboard-productivity-gauge-value span {
        color: var(--muted-foreground);
        font-size: 0.875rem;
    }

    .dashboard-productivity-gauge-scale {
        display: flex;
        justify-content: space-between;
        padding: 0 0.25rem;
        color: var(--muted-foreground);
        font-size: 0.6875rem;
    }

    .global-plan-count {
        display: grid;
        min-width: 1.75rem;
        height: 1.75rem;
        place-items: center;
        border: 1px solid hsl(var(--border));
        border-radius: 0.375rem;
        color: hsl(var(--muted-foreground));
        font-size: 0.75rem;
        font-variant-numeric: tabular-nums;
    }

    :global(.global-plan-list) {
        display: grid;
        gap: 0.375rem;
    }

    :global(.dashboard-plan-card) {
        min-height: 3.5rem;
        border: 1px solid var(--border);
        border-radius: 0.5rem;
        background: var(--card);
        padding: 0.625rem 0.75rem;
    }

    :global(.global-plan-row) {
        display: grid;
        min-width: 0;
        min-height: 3.75rem;
        align-items: center;
        grid-template-columns: auto minmax(0, 1fr);
        gap: 0.375rem;
        transition: background-color 160ms ease;
    }

    :global(.global-plan-row:hover) {
        background: hsl(var(--accent) / 0.32);
    }

    :global(.global-plan-status),
    :global(.global-plan-identifier),
    :global(.global-plan-title),
    :global(.global-plan-meta) {
        min-width: 0;
    }

    :global(.global-plan-meta) {
        grid-column: 1 / -1;
    }

    @media (min-width: 640px) {
        :global(.dashboard-plan-row) {
            grid-template-columns: 6rem 4rem minmax(0, 1fr) auto;
        }

        :global(.dashboard-plan-identifier) {
            grid-column: 2;
        }

        :global(.dashboard-plan-title) {
            grid-column: 3;
        }

        :global(.dashboard-plan-meta) {
            grid-column: 4;
        }

        :global(.global-plan-row) {
            grid-template-columns: 6rem 4rem minmax(0, 1fr) auto;
        }

        :global(.global-plan-identifier) {
            grid-column: 2;
        }

        :global(.global-plan-title) {
            grid-column: 3;
        }

        :global(.global-plan-meta) {
            grid-column: 4;
        }
    }

    .global-panel-title {
        font-size: 1.125rem;
        font-weight: 650;
        letter-spacing: -0.02em;
        line-height: 1.35;
    }

    .global-panel-description {
        margin-top: 0.35rem;
        max-width: 34rem;
        color: hsl(var(--muted-foreground));
        font-size: 0.875rem;
        line-height: 1.4rem;
    }

    :global(.global-list-row),
    .global-recommendation,
    :global(.global-project-row) {
        display: flex;
        min-width: 0;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        border-bottom: 1px solid hsl(var(--border) / 0.65);
        padding: 0.75rem 0;
        transition: background-color 160ms ease;
    }

    :global(.global-list-row:last-child),
    .global-recommendation:last-child,
    :global(.global-project-row:last-child) {
        border-bottom: 0;
    }

    :global(.global-list-row:hover),
    .global-recommendation:hover,
    :global(.global-project-row:hover) {
        background: hsl(var(--accent) / 0.32);
    }

    .global-project-list {
        display: grid;
        gap: 0.75rem;
        grid-template-columns: minmax(0, 1fr);
    }

    .global-project-list :global(.global-project-row) {
        align-items: stretch;
        flex-direction: column;
        gap: 0.75rem;
        border: 1px solid var(--border);
        border-radius: 0.5rem;
        background: var(--card);
        padding: 1rem;
    }

    @media (min-width: 1024px) {
        .global-project-list {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .global-recommendation {
        align-items: flex-start;
    }

    .global-mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.6875rem;
        letter-spacing: 0.01em;
    }

    .global-mono span {
        color: hsl(var(--border));
    }

    :global(.global-row-action),
    :global(.global-inline-link) {
        display: inline-flex;
        flex-shrink: 0;
        align-items: center;
        gap: 0.35rem;
        color: hsl(var(--muted-foreground));
        font-size: 0.6875rem;
        transition: color 160ms ease;
    }

    :global(.global-list-row:hover .global-row-action),
    :global(.global-inline-link:hover) {
        color: hsl(var(--foreground));
    }

    .global-summary-list,
    .global-summary-empty {
        height: clamp(18rem, 38vh, 24rem);
    }

    .global-summary-list {
        display: grid;
        min-height: 0;
        gap: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
        border-top: 1px solid var(--border);
        scrollbar-gutter: stable;
    }

    :global(.global-summary-card) {
        align-items: center;
        border: 0;
        border-bottom: 1px solid var(--border);
        border-radius: 0;
        background: transparent;
        padding: 0.75rem 0.5rem;
        transition: background-color 160ms ease;
    }

    :global(.global-summary-card:hover) {
        background: color-mix(in oklab, var(--accent) 70%, var(--card));
    }

    :global(.global-summary-card:last-child) {
        border-bottom: 0;
    }

    .global-summary-task-content {
        display: flex;
        min-width: 0;
        align-items: flex-start;
        gap: 0.75rem;
    }

    .global-risk-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-top: 0.5rem;
        font-size: 0.6875rem;
    }

    .global-empty {
        display: grid;
        gap: 0.35rem;
        padding: 1rem 0;
        color: hsl(var(--muted-foreground));
        font-size: 0.8125rem;
    }

    .global-empty span {
        max-width: 30rem;
        font-size: 0.75rem;
        line-height: 1.35rem;
    }

    .global-activity-list {
        padding: 0;
    }

    .global-activity-item {
        display: flex;
        gap: 0.875rem;
        border-bottom: 1px solid hsl(var(--border) / 0.65);
        padding: 0.9rem 0;
    }

    .global-activity-item:last-child {
        border-bottom: 0;
    }

    .global-activity-marker {
        display: grid;
        width: 1.5rem;
        height: 1.5rem;
        flex-shrink: 0;
        place-items: center;
        border: 1px solid hsl(var(--border));
        border-radius: 999px;
        color: hsl(var(--muted-foreground));
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.5625rem;
    }

    @media (max-width: 639px) {
        .global-dashboard {
            --dashboard-panel-padding: 0;
        }

        .global-panel-heading {
            gap: 0.75rem;
        }

        .dashboard-productivity-panel {
            padding-bottom: 1.5rem;
        }

        .global-summary-list,
        .global-summary-empty {
            height: auto;
        }

        .global-summary-list {
            overflow-y: visible;
            scrollbar-gutter: auto;
        }

        :global(.global-summary-card) {
            padding-inline: 0;
        }

        :global(.global-list-row),
        .global-recommendation,
        :global(.global-project-row) {
            align-items: flex-start;
            padding-block: 0.75rem;
        }

        :global(.global-row-action) {
            max-width: 9rem;
            text-align: right;
        }

        :global(.global-stat-card) {
            padding: 0.25rem;
        }

        .global-stat-label {
            font-size: 0.9375rem;
        }

        .global-stat-value {
            font-size: 1.375rem;
        }

        .dashboard-productivity-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

    }
</style>
