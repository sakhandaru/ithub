<script module lang="ts">
    import AdminManagementRoute from '@/actions/App/Http/Controllers/AdminManagementController';

    export const layout = {
        breadcrumbs: [{ title: 'Administrasi', href: AdminManagementRoute.url('overview') }],
    };
</script>

<script lang="ts">
    import ActivityIcon from 'carbon-icons-svelte/lib/Activity.svelte';
    import Search from 'carbon-icons-svelte/lib/Search.svelte';
    import AdminManagementController from '@/actions/App/Http/Controllers/AdminManagementController';
    import ActivityTable, { matchesActivity } from '@/components/ActivityTable.svelte';
    import type { ActivityItem } from '@/components/ActivityTable.svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/PageHeader.svelte';

    type Pagination = { current_page: number; last_page: number; total: number; from: number | null; to: number | null; previous_url: string | null; next_url: string | null; per_page: number };

    let { activities, activityPagination }: { activities: ActivityItem[]; activityPagination: Pagination } = $props();
    let search = $state('');
    const filteredActivities = $derived(activities.filter((activity) => matchesActivity(activity, search)));
</script>

<AppHead title="Audit Log" />

<div class="flex min-w-0 flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader breadcrumbs={[{ label: 'Administrasi', href: AdminManagementController.url('overview') }, { label: 'Audit Log', icon: 'activity', count: activityPagination.total }]}>
        {#snippet actions()}
            <label class="relative h-7 w-52 sm:w-60">
                <span class="sr-only">Cari Audit Log</span>
                <Search class="pointer-events-none absolute left-2.5 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                <input bind:value={search} type="search" placeholder="Cari Audit Log..." class="h-7 w-full rounded-md border border-border/80 bg-background pl-8 pr-3 text-xs outline-none transition-colors placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20" />
            </label>
        {/snippet}
    </PageHeader>

    {#if activities.length === 0}
        <section class="rounded-lg border border-dashed border-border/80 px-6 py-14 text-center">
            <ActivityIcon class="mx-auto size-8 text-muted-foreground" aria-hidden="true" />
            <p class="mt-3 text-sm font-medium">Belum ada Audit Log.</p>
            <p class="mt-1 text-sm text-muted-foreground">Perubahan penting pada sistem akan muncul di sini.</p>
        </section>
    {:else}
        <ActivityTable activities={filteredActivities} pagination={activityPagination} includeWorkspace label="Audit Log" />
    {/if}
</div>
