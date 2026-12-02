<script lang="ts">
    import ApexChart from '@/components/ApexChart.svelte';
    import type { Member } from '@/pages/PerformanceManager.svelte';

    let { members }: { members: Member[] } = $props();
    const activeTasks = $derived(members.reduce((sum, member) => sum + member.active_tasks, 0));
    const overdueTasks = $derived(members.reduce((sum, member) => sum + member.overdue_tasks, 0));
    const blockers = $derived(members.reduce((sum, member) => sum + member.active_blockers, 0));
    const planned = $derived(members.reduce((sum, member) => sum + member.planned_points, 0));
    const capacity = $derived(members.reduce((sum, member) => sum + (member.capacity_points ?? 0), 0));
    const rows = $derived([...members].sort((left, right) => right.active_tasks - left.active_tasks));
    const maxTasks = $derived(Math.max(...members.map((member) => member.active_tasks), 1));
    const chartTheme = { fontFamily: 'inherit', foreColor: '#737373' };
    const toolbar = { show: false };
    const workloadOptions = $derived({ chart: { type: 'bar', height: Math.max(190, rows.length * 23 + 20), toolbar, animations: { enabled: false } }, colors: ['#525252'], plotOptions: { bar: { horizontal: true, barHeight: '58%', borderRadius: 3 } }, grid: { show: false }, xaxis: { categories: rows.map((member) => member.name), max: maxTasks + 1, labels: { show: false }, axisBorder: { show: false }, axisTicks: { show: false } }, yaxis: { labels: { style: { fontSize: '10px', colors: ['#737373'] }, maxWidth: 70 } }, dataLabels: { enabled: true, offsetX: 5, style: { fontSize: '10px', fontWeight: 600, colors: ['#171717'] }, background: { enabled: false } }, tooltip: { theme: 'light' }, legend: { show: false }, theme: chartTheme });
    const workloadSeries = $derived([{ name: 'Task aktif', data: rows.map((member) => member.active_tasks) }]);
    const capacityOptions = $derived({ chart: { type: 'bar', height: 190, toolbar, animations: { enabled: false } }, colors: ['#171717', '#a3a3a3'], plotOptions: { bar: { horizontal: false, columnWidth: '48%', borderRadius: 2 } }, grid: { borderColor: '#e5e5e5', strokeDashArray: 4 }, xaxis: { categories: rows.map((member) => member.name), labels: { rotate: -45, style: { fontSize: '9px' } }, axisBorder: { show: false }, axisTicks: { show: false } }, yaxis: { labels: { show: false } }, dataLabels: { enabled: false }, legend: { position: 'top', horizontalAlign: 'right', fontSize: '10px' }, tooltip: { theme: 'light' }, theme: chartTheme });
    const capacitySeries = $derived([{ name: 'Direncanakan', data: rows.map((member) => member.planned_points) }, { name: 'Kapasitas', data: rows.map((member) => member.capacity_points ?? 0) }]);
    const riskOptions = $derived({ chart: { type: 'bar', height: 170, stacked: true, toolbar, animations: { enabled: false } }, colors: ['#ef4444', '#d4d4d4'], plotOptions: { bar: { horizontal: true, barHeight: '55%', borderRadius: 2 } }, grid: { show: false }, xaxis: { categories: ['Task terlambat', 'Blocker aktif'], max: Math.max(overdueTasks, blockers, 1), labels: { show: false }, axisBorder: { show: false }, axisTicks: { show: false } }, yaxis: { labels: { style: { fontSize: '10px' } } }, dataLabels: { enabled: false }, legend: { show: false }, theme: chartTheme });
    const riskSeries = $derived([{ name: 'Sinyal', data: [overdueTasks, blockers] }, { name: 'Sisa anggota', data: [Math.max(members.length - overdueTasks, 0), Math.max(members.length - blockers, 0)] }]);
    const blockerTypes = $derived.by(() => Object.entries(members.flatMap((member) => member.blocker_details).reduce<Record<string, number>>((counts, blocker) => { counts[blocker.type] = (counts[blocker.type] ?? 0) + 1; return counts; }, {})));
    const blockerOptions = $derived({ chart: { type: 'bar', height: 170, toolbar, animations: { enabled: false } }, colors: ['#737373'], plotOptions: { bar: { horizontal: true, barHeight: '48%', borderRadius: 2, distributed: true } }, grid: { show: false }, xaxis: { categories: blockerTypes.map(([type]) => type), labels: { show: false }, axisBorder: { show: false }, axisTicks: { show: false } }, yaxis: { labels: { style: { fontSize: '10px' } } }, dataLabels: { enabled: true, offsetX: 5, style: { fontSize: '10px', colors: ['#171717'] }, background: { enabled: false } }, legend: { show: false }, theme: chartTheme });
    const blockerSeries = $derived([{ name: 'Blocker', data: blockerTypes.map(([, count]) => count) }]);
</script>

<section class="grid gap-4" aria-label="Analitik tim">
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <article class="rounded-lg border border-border/80 bg-card p-4 md:col-span-2"><div class="flex items-start justify-between gap-4"><div><p class="text-xs font-medium text-muted-foreground">Beban kerja anggota</p><div class="mt-1 flex items-baseline gap-2"><p class="text-2xl font-semibold tracking-tight tabular-nums">{activeTasks}</p><span class="text-sm text-muted-foreground">task aktif</span></div></div><span class="text-xs text-muted-foreground">{members.length} anggota</span></div><ApexChart options={workloadOptions} series={workloadSeries} class="-mx-2 mt-2" /></article>
        <article class="rounded-lg border border-border/80 bg-card p-4"><div class="flex items-start justify-between"><div><p class="text-xs font-medium text-muted-foreground">Kapasitas vs rencana</p><p class="mt-1 text-2xl font-semibold tracking-tight tabular-nums">{planned}<span class="text-sm font-normal text-muted-foreground"> / {capacity || '—'} pt</span></p></div><span class="text-xs text-muted-foreground">snapshot</span></div><ApexChart options={capacityOptions} series={capacitySeries} class="-mx-2 mt-2" /></article>
        <article class="rounded-lg border border-border/80 bg-card p-4"><div class="flex items-start justify-between"><div><p class="text-xs font-medium text-muted-foreground">Sinyal risiko</p><p class="mt-1 text-2xl font-semibold tracking-tight tabular-nums">{overdueTasks + blockers}</p></div><span class="text-xs text-destructive">perlu dilihat</span></div><ApexChart options={riskOptions} series={riskSeries} class="-mx-2 mt-2" /></article>
        <article class="rounded-lg border border-border/80 bg-card p-4"><div class="flex items-start justify-between"><div><p class="text-xs font-medium text-muted-foreground">Blocker aktif</p><p class="mt-1 text-2xl font-semibold tracking-tight tabular-nums">{blockers}</p></div><span class="text-xs text-muted-foreground">berdasarkan tipe</span></div>{#if blockerTypes.length > 0}<ApexChart options={blockerOptions} series={blockerSeries} class="-mx-2 mt-2" />{:else}<div class="flex h-44 items-center justify-center text-xs text-muted-foreground">Tidak ada blocker aktif</div>{/if}</article>
    </div>
</section>

