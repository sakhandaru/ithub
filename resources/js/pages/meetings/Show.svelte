<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import MeetingRichText from '@/components/MeetingRichText.svelte';
    import { Button } from '@/components/ui/button';
    import { index as meetingsIndex } from '@/routes/meetings';
    import { toUrl } from '@/lib/utils';

    type Meeting = { title: string; held_at: string | null; organizer: string | null; agenda: string | null; discussion: string | null; decisions: string | null; status: string; units: { name: string }[]; participants: { name: string }[]; project: { name: string } | null; action_items: { id: string; description: string; due_date: string | null; assignee: { name: string } | null }[] };
    let { meeting }: { meeting: Meeting } = $props();
</script>

<AppHead title={meeting.title} />
<div class="flex min-w-0 flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader breadcrumbs={[{ label: 'Meeting & Notulen', href: toUrl(meetingsIndex()), icon: 'activity' }, { label: meeting.title }]}>
        {#snippet actions()}<Button variant="ghost" class="h-7 px-2.5 text-xs" asChild>{#snippet children(props)}<Link href={toUrl(meetingsIndex())} {...props}>Kembali</Link>{/snippet}</Button>{/snippet}
    </PageHeader>
    <article class="mx-auto w-full max-w-3xl pb-24 pt-5 sm:pt-10">
        <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">{meeting.title}</h1>
        <dl class="mt-7 divide-y divide-border/60 border-b border-border/60 text-sm">
            <div class="grid grid-cols-[7rem_minmax(0,1fr)] gap-3 py-3"><dt class="text-muted-foreground">Status</dt><dd>{meeting.status === 'completed' ? 'Selesai' : 'Draft'}</dd></div>
            <div class="grid grid-cols-[7rem_minmax(0,1fr)] gap-3 py-3"><dt class="text-muted-foreground">Tanggal</dt><dd>{meeting.held_at ? new Date(meeting.held_at).toLocaleString('id-ID') : 'Belum ditentukan'}</dd></div>
            <div class="grid grid-cols-[7rem_minmax(0,1fr)] gap-3 py-3"><dt class="text-muted-foreground">Penyelenggara</dt><dd>{meeting.organizer || 'Belum ditentukan'}</dd></div>
            <div class="grid grid-cols-[7rem_minmax(0,1fr)] gap-3 py-3"><dt class="text-muted-foreground">Unit</dt><dd>{meeting.units.map((unit) => unit.name).join(', ') || 'Standalone'}</dd></div>
            <div class="grid grid-cols-[7rem_minmax(0,1fr)] gap-3 py-3"><dt class="text-muted-foreground">Peserta</dt><dd>{meeting.participants.map((person) => person.name).join(', ') || 'Belum ada'}</dd></div>
            <div class="grid grid-cols-[7rem_minmax(0,1fr)] gap-3 py-3"><dt class="text-muted-foreground">Project</dt><dd>{meeting.project?.name || 'Tanpa Project'}</dd></div>
        </dl>
        <div class="mt-12 space-y-10">
            {#if meeting.agenda}<section><h2 class="text-lg font-semibold">Agenda</h2><p class="mt-3 whitespace-pre-wrap text-sm leading-7">{meeting.agenda}</p></section>{/if}
            <section class="border-t border-border/60 pt-7"><h2 class="text-lg font-semibold">Notulen</h2><MeetingRichText value={meeting.discussion ?? ''} readonly /></section>
            {#if meeting.decisions}<section class="border-t border-border/60 pt-7"><h2 class="text-lg font-semibold">Keputusan</h2><p class="mt-3 whitespace-pre-wrap text-sm leading-7">{meeting.decisions}</p></section>{/if}
            {#if meeting.action_items.length}<section class="border-t border-border/60 pt-7"><h2 class="text-lg font-semibold">Tindak lanjut</h2><ul class="mt-3 divide-y divide-border/60">{#each meeting.action_items as item (item.id)}<li class="flex flex-wrap justify-between gap-2 py-2 text-sm"><span>{item.description}</span><span class="text-muted-foreground">{item.assignee?.name ?? 'Tanpa PIC'}{item.due_date ? ` · ${item.due_date}` : ''}</span></li>{/each}</ul></section>{/if}
        </div>
    </article>
</div>
