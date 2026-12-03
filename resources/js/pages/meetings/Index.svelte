<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import { Button } from '@/components/ui/button';
    import Add from 'carbon-icons-svelte/lib/Add.svelte';
    import Calendar from 'carbon-icons-svelte/lib/Calendar.svelte';

    type Meeting = { id: string; title: string; held_at: string | null; status: string; creator: string | null; units: string[]; project: string | null };
    let { meetings }: { meetings: { data: Meeting[] } } = $props();
</script>

<AppHead title="Meeting & Notulen" />
<div class="flex min-w-0 flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader breadcrumbs={[{ label: 'Meeting & Notulen', icon: 'activity' }]}>
        {#snippet actions()}
            <Button variant="outline" class="h-7 shrink-0 border-border/80 bg-background px-2.5 text-xs" asChild>
                {#snippet children(props)}<Link href="/meetings/create" {...props}><Add class="size-3.5" aria-hidden="true" />Buat meeting</Link>{/snippet}
            </Button>
        {/snippet}
    </PageHeader>
    {#if meetings.data.length}
        <ul class="divide-y divide-border/70 overflow-hidden rounded-lg border border-border/70 bg-card" aria-label="Daftar meeting">
            {#each meetings.data as meeting (meeting.id)}
                <li><Link href={`/meetings/${meeting.id}`} class="flex min-w-0 flex-wrap items-center justify-between gap-3 px-4 py-3 hover:bg-muted/25 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring sm:px-5"><div class="min-w-0"><h2 class="truncate text-sm font-medium">{meeting.title}</h2><p class="mt-1 truncate text-xs text-muted-foreground">{meeting.units.join(', ') || 'Standalone'}{meeting.project ? ` · ${meeting.project}` : ''} · {meeting.creator ?? 'Pembuat'}</p></div><div class="flex shrink-0 items-center gap-3 text-xs text-muted-foreground"><span class="inline-flex items-center gap-1"><Calendar class="size-3.5" aria-hidden="true" />{meeting.held_at ? new Date(meeting.held_at).toLocaleDateString('id-ID') : 'Tanpa tanggal'}</span><span class="rounded-md border border-border/70 px-2 py-0.5">{meeting.status === 'completed' ? 'Selesai' : 'Draft'}</span></div></Link></li>
            {/each}
        </ul>
    {:else}<section class="flex min-h-64 flex-col items-center justify-center rounded-lg border border-dashed border-border/80 bg-card px-6 py-12 text-center"><Calendar class="size-8 text-muted-foreground" aria-hidden="true" /><h2 class="mt-4 text-sm font-semibold">Belum ada meeting</h2><p class="mt-1 text-sm text-muted-foreground">Buat meeting pertama untuk mencatat pembahasan dan tindak lanjut.</p></section>{/if}
</div>
