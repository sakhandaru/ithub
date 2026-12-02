<script module lang="ts">
    import performance from '@/routes/performance';

    export const layout = { breadcrumbs: [{ title: 'Kinerja tim', href: performance.team() }] };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import ArrowRight from 'carbon-icons-svelte/lib/ArrowRight.svelte';
    import CalendarDays from 'carbon-icons-svelte/lib/Calendar.svelte';
    import ListTodo from 'carbon-icons-svelte/lib/Task.svelte';
    import User from 'carbon-icons-svelte/lib/User.svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import PersonChip from '@/components/PersonChip.svelte';
    import TeamAnalytics from '@/components/TeamAnalytics.svelte';
    import MemberPerformanceController from '@/actions/App/Http/Controllers/MemberPerformanceController';
    import { toUrl } from '@/lib/utils';

    export type Blocker = { id: string; task_id: string; task_identifier: string; task_title: string; workspace_id: string | null; project_id: string; type: string; description: string; waiting_on: string | null; help_needed: string | null };
    export type Member = { id: number; name: string; email: string; active_tasks: number; overdue_tasks: number; active_blockers: number; blocker_details: Blocker[]; planned_points: number; active_points: number; capacity_points: number | null };
    type Period = '7' | '30' | '90' | 'custom';
    type Tab = 'coordination' | 'analytics';

    let { period, periodStart, periodEnd, members }: { period: Period; periodStart: string; periodEnd: string; members: Member[] } = $props();
    let activeTab = $state<Tab>('coordination');
    let search = $state('');
    let filter = $state<'all' | 'attention'>('attention');
    let customStart = $state(periodStart);
    let customEnd = $state(periodEnd);

    const needsAttention = (member: Member): boolean => member.overdue_tasks > 0 || member.active_blockers > 0 || (member.capacity_points !== null && member.planned_points > member.capacity_points);
    const visibleMembers = $derived(members.filter((member) => {
        const matchesSearch = `${member.name} ${member.email}`.toLowerCase().includes(search.trim().toLowerCase());
        const matchesFilter = filter === 'all' || (filter === 'attention' && needsAttention(member));
        return matchesSearch && matchesFilter;
    }).sort((left, right) => right.overdue_tasks - left.overdue_tasks || right.active_blockers - left.active_blockers || right.active_tasks - left.active_tasks));
    const activeTasks = $derived(members.reduce((total, member) => total + member.active_tasks, 0));
    const overdueTasks = $derived(members.reduce((total, member) => total + member.overdue_tasks, 0));
    const blockers = $derived(members.reduce((total, member) => total + member.active_blockers, 0));
    const plannedPoints = $derived(members.reduce((total, member) => total + member.planned_points, 0));
    const capacityPoints = $derived(members.reduce((total, member) => total + (member.capacity_points ?? 0), 0));
    const periodLabel = $derived(period === 'custom' ? `${periodStart} – ${periodEnd}` : `${period} hari terakhir`);
    const memberUrl = (member: Member): string => toUrl(MemberPerformanceController.url(member.id));
    const workloadLabel = (member: Member): string => member.capacity_points === null ? 'Belum diatur' : `${member.planned_points}/${member.capacity_points} pt`;
    const visitPeriod = (nextPeriod: Period, startDate = customStart, endDate = customEnd): void => {
        if (nextPeriod === 'custom' && (!startDate || !endDate || startDate > endDate)) return;
        const query = nextPeriod === 'custom' ? { period: nextPeriod, start_date: startDate, end_date: endDate } : { period: nextPeriod };
        router.visit(toUrl(performance.team({ query })), { preserveScroll: true, preserveState: true });
    };
    const updatePeriod = (event: Event): void => visitPeriod((event.currentTarget as HTMLSelectElement).value as Period);
    const updateCustomPeriod = (): void => visitPeriod('custom');
</script>

<AppHead title="Kinerja tim" />

<div class="mx-auto flex min-w-0 w-full max-w-6xl flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader breadcrumbs={[{ label: 'Kinerja tim', icon: 'analytics' }]}>
        {#snippet actions()}
            <div class="flex max-w-full flex-wrap items-center justify-end gap-1.5">
                <label class="sr-only" for="performance-period">Periode analitik</label>
                <div class="relative"><CalendarDays class="pointer-events-none absolute left-2.5 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" aria-hidden="true" /><select id="performance-period" value={period} onchange={updatePeriod} class="h-8 w-36 appearance-none rounded-md border border-border/80 bg-background pl-8 pr-2 text-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"><option value="7">7 hari terakhir</option><option value="30">30 hari terakhir</option><option value="90">90 hari terakhir</option><option value="custom">Tanggal kustom</option></select></div>
                <div class="inline-flex rounded-md border border-border/80 bg-muted/40 p-0.5" role="tablist" aria-label="Tampilan kinerja tim"><button type="button" role="tab" aria-selected={activeTab === 'coordination'} class={`min-h-7 rounded px-2.5 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring ${activeTab === 'coordination' ? 'bg-background font-medium text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'}`} onclick={() => { activeTab = 'coordination'; }}>Koordinasi</button><button type="button" role="tab" aria-selected={activeTab === 'analytics'} class={`min-h-7 rounded px-2.5 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring ${activeTab === 'analytics' ? 'bg-background font-medium text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'}`} onclick={() => { activeTab = 'analytics'; }}>Analitik</button></div>
            </div>
        {/snippet}
    </PageHeader>

    {#if period === 'custom'}<div class="flex flex-wrap items-center justify-end gap-2 border-b border-border/70 pb-3"><label class="text-xs text-muted-foreground" for="performance-period-start">Mulai</label><input id="performance-period-start" type="date" bind:value={customStart} max={customEnd} onchange={updateCustomPeriod} class="h-8 rounded-md border border-input bg-background px-2 text-xs outline-none focus-visible:ring-2 focus-visible:ring-ring" /><label class="text-xs text-muted-foreground" for="performance-period-end">Selesai</label><input id="performance-period-end" type="date" bind:value={customEnd} min={customStart} onchange={updateCustomPeriod} class="h-8 rounded-md border border-input bg-background px-2 text-xs outline-none focus-visible:ring-2 focus-visible:ring-ring" /></div>{/if}

    {#if activeTab === 'analytics'}
        <TeamAnalytics {members} />
    {:else}
        <section class="grid grid-cols-2 divide-x divide-border/70 border-y border-border/70 sm:grid-cols-4" aria-label="Ringkasan kinerja tim"><div class="px-3 py-3 first:pl-0"><p class="text-xs text-muted-foreground">Task aktif</p><p class="mt-1 text-xl font-semibold tabular-nums">{activeTasks}</p></div><div class="px-3 py-3"><p class="text-xs text-muted-foreground">Terlambat</p><p class="mt-1 text-xl font-semibold tabular-nums {overdueTasks > 0 ? 'text-destructive' : ''}">{overdueTasks}</p></div><div class="px-3 py-3"><p class="text-xs text-muted-foreground">Blocker</p><p class="mt-1 text-xl font-semibold tabular-nums {blockers > 0 ? 'text-destructive' : ''}">{blockers}</p></div><div class="px-3 py-3 last:pr-0"><p class="text-xs text-muted-foreground">Kapasitas</p><p class="mt-1 text-xl font-semibold tabular-nums">{plannedPoints}<span class="text-xs font-normal text-muted-foreground">/{capacityPoints || '—'} pt</span></p></div></section>
        <section class="flex flex-col gap-3 border-b border-border/70 pb-4 sm:flex-row sm:items-end sm:justify-between" aria-label="Filter anggota"><div><p class="text-sm font-semibold">Perlu tindakan</p><p class="mt-1 text-xs text-muted-foreground">Anggota yang membutuhkan konteks, bantuan, atau keputusan.</p></div><div class="flex flex-col gap-2 sm:flex-row"><label class="sr-only" for="member-search">Cari anggota</label><input id="member-search" bind:value={search} class="h-9 rounded-md border border-input bg-background px-3 text-sm outline-none placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring" placeholder="Cari anggota" /><label class="sr-only" for="member-filter">Filter anggota</label><select id="member-filter" bind:value={filter} class="h-9 rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"><option value="attention">Perlu tindakan</option><option value="all">Semua anggota</option></select></div></section>
        {#if visibleMembers.length === 0}<section class="border-y border-border/70 py-12 text-center"><User class="mx-auto size-6 text-muted-foreground" aria-hidden="true" /><p class="mt-3 text-sm font-medium">Tidak ada anggota yang cocok</p><p class="mt-1 text-xs text-muted-foreground">Coba ubah pencarian atau filter.</p></section>{:else}<section class="overflow-hidden rounded-lg border border-border/80 bg-card" aria-labelledby="members-title"><div class="flex items-center justify-between border-b border-border/70 px-3 py-2.5"><h2 id="members-title" class="text-sm font-semibold">Anggota tim</h2><span class="text-xs tabular-nums text-muted-foreground">{visibleMembers.length} dari {members.length}</span></div><div class="overflow-x-auto"><table class="w-full min-w-[42rem] border-collapse text-left text-xs"><caption class="sr-only">Daftar anggota tim dan sinyal kinerja</caption><thead class="bg-muted/30 text-muted-foreground"><tr><th class="border-r border-border/60 px-3 py-2 font-medium"><span class="inline-flex items-center gap-1.5"><User class="size-3.5" aria-hidden="true" />Anggota</span></th><th class="border-r border-border/60 px-3 py-2 font-medium"><span class="inline-flex items-center gap-1.5"><ListTodo class="size-3.5" aria-hidden="true" />Task aktif</span></th><th class="border-r border-border/60 px-3 py-2 font-medium">Terlambat</th><th class="border-r border-border/60 px-3 py-2 font-medium">Beban</th><th class="px-3 py-2 font-medium">Aksi</th></tr></thead><tbody>{#each visibleMembers as member (member.id)}<tr class="border-b border-border/70 last:border-b-0 hover:bg-muted/20"><td class="border-r border-border/60 px-3 py-2.5"><a href={memberUrl(member)} class="inline-flex min-w-0 items-center rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"><PersonChip user={member} size="size-5" class="max-w-44 !gap-1 !px-1.5 !py-0.5 !text-[11px]" /></a></td><td class="border-r border-border/60 px-3 py-2.5 tabular-nums">{member.active_tasks}</td><td class="border-r border-border/60 px-3 py-2.5 tabular-nums {member.overdue_tasks > 0 ? 'font-medium text-destructive' : 'text-muted-foreground'}">{member.overdue_tasks}</td><td class="border-r border-border/60 px-3 py-2.5 text-muted-foreground">{workloadLabel(member)}</td><td class="px-3 py-2.5"><a href={memberUrl(member)} class="inline-flex items-center gap-1.5 font-medium hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">Buka profil <ArrowRight class="size-3.5" aria-hidden="true" /></a></td></tr>{/each}</tbody></table></div><div class="border-t border-border/70 px-3 py-2 text-xs text-muted-foreground">Periode {periodLabel}</div></section>{/if}
    {/if}
</div>

