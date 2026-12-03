<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import MeetingRichText from '@/components/MeetingRichText.svelte';
    import MeetingMultiSelect from '@/components/MeetingMultiSelect.svelte';
    import PersonSelect from '@/components/PersonSelect.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import MeetingController from '@/actions/App/Http/Controllers/MeetingController';
    import { index as meetingsIndex } from '@/routes/meetings';
    import { toUrl } from '@/lib/utils';

    type Option = { id: string | number; name: string };
    type ActionItem = { id: string; description: string; due_date: string | null; assignee_id: number | null };
    type Meeting = { id: string; title: string; held_at: string | null; organizer: string | null; agenda: string | null; discussion: string | null; decisions: string | null; status: string; project_id: string | null; units: Option[]; participants: Option[]; action_items: ActionItem[] };
    let { meeting = null, canManageContext, units, people, projects }: { meeting: Meeting | null; canManageContext: boolean; units: Option[]; people: Option[]; projects: Option[] } = $props();
    const endpoint = $derived(meeting ? MeetingController.update.form(meeting.id) : MeetingController.store.form());
    const members = $derived(people.map((person) => ({ id: Number(person.id), name: person.name })));
    let status = $state('draft');
    let projectId = $state('none');
    let newActionItems = $state([0]);
    onMount(() => { status = meeting?.status ?? 'draft'; projectId = meeting?.project_id ?? 'none'; });
</script>

<AppHead title={meeting?.title || 'Meeting baru'} />
<div class="flex min-w-0 flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader breadcrumbs={[{ label: 'Meeting & Notulen', href: toUrl(meetingsIndex()), icon: 'activity' }, { label: meeting?.title || 'Meeting baru' }]}>
        {#snippet actions()}
            <Button variant="ghost" class="h-7 px-2.5 text-xs" asChild>{#snippet children(props)}<Link href={toUrl(meetingsIndex())} {...props}>Kembali</Link>{/snippet}</Button>
            <Button type="submit" form="meeting-editor" class="h-7 px-3 text-xs">Simpan</Button>
        {/snippet}
    </PageHeader>

    <Form id="meeting-editor" {...endpoint} class="mx-auto w-full max-w-3xl pb-24 pt-5 sm:pt-10">
        {#snippet children({ errors, processing })}
            <label class="block"><span class="sr-only">Judul meeting</span><input name="title" value={meeting?.title ?? ''} required maxlength="180" placeholder="Meeting baru" class="w-full bg-transparent text-3xl font-semibold tracking-tight outline-none placeholder:text-muted-foreground/60 focus-visible:ring-0 sm:text-4xl" /></label>
            {#if errors.title}<p class="mt-2 text-sm text-destructive">{errors.title}</p>{/if}

            <div class="mt-7 divide-y divide-border/60 border-b border-border/60 text-sm">
                <div class="grid min-h-12 grid-cols-[7rem_minmax(0,1fr)] items-center gap-3 py-2"><span class="text-muted-foreground">Status</span><div class="max-w-xs"><Select bind:value={status}><SelectTrigger class="h-8 w-full border-border/70 bg-background px-2.5 text-sm">{status === 'completed' ? 'Selesai' : 'Draft'}</SelectTrigger><SelectContent><SelectItem value="draft">Draft</SelectItem><SelectItem value="completed">Selesai</SelectItem></SelectContent></Select><input type="hidden" name="status" value={status} /></div></div>
                <label class="grid min-h-12 grid-cols-[7rem_minmax(0,1fr)] items-center gap-3 py-2"><span class="text-muted-foreground">Tanggal</span><Input name="held_at" type="datetime-local" value={meeting?.held_at?.slice(0, 16) ?? ''} class="h-8 max-w-xs border-border/70 text-sm" /></label>
                <label class="grid min-h-12 grid-cols-[7rem_minmax(0,1fr)] items-center gap-3 py-2"><span class="text-muted-foreground">Penyelenggara</span><Input name="organizer" value={meeting?.organizer ?? ''} placeholder="Belum ditentukan" class="h-8 max-w-xs border-border/70 text-sm" /></label>
                <div class="py-2"><MeetingMultiSelect label="Unit" name="unit_ids" options={units} selected={meeting?.units.map((unit) => unit.id) ?? []} disabled={!canManageContext} /></div>
                <div class="py-2"><MeetingMultiSelect label="Peserta" name="participant_ids" options={people} selected={meeting?.participants.map((person) => person.id) ?? []} disabled={!canManageContext} showAvatars /></div>
                <div class="grid min-h-12 grid-cols-[7rem_minmax(0,1fr)] items-center gap-3 py-2"><span class="text-muted-foreground">Project</span><div class="max-w-xs"><Select bind:value={projectId} disabled={!canManageContext}><SelectTrigger class="h-8 w-full border-border/70 bg-background px-2.5 text-sm">{projects.find((project) => String(project.id) === projectId)?.name ?? 'Tanpa Project'}</SelectTrigger><SelectContent><SelectItem value="none">Tanpa Project</SelectItem>{#each projects as project (project.id)}<SelectItem value={String(project.id)}>{project.name}</SelectItem>{/each}</SelectContent></Select><input type="hidden" name="project_id" value={projectId === 'none' ? '' : projectId} /></div></div>
            </div>
            <p class="mt-2 text-xs text-muted-foreground">Meeting tanpa Unit hanya dapat dilihat pembuat dan peserta.</p>

            <div class="mt-12 space-y-10">
                <section class="space-y-3"><h2 class="text-lg font-semibold">Agenda</h2><textarea name="agenda" rows="3" placeholder="Apa yang akan dibahas?" class="w-full resize-y bg-transparent text-sm leading-7 outline-none placeholder:text-muted-foreground/70">{meeting?.agenda ?? ''}</textarea></section>
                <section class="border-t border-border/60 pt-7"><h2 class="text-lg font-semibold">Notulen</h2><MeetingRichText value={meeting?.discussion ?? ''} /></section>
                <section class="space-y-3 border-t border-border/60 pt-7"><h2 class="text-lg font-semibold">Keputusan</h2><textarea name="decisions" rows="3" placeholder="Apa yang disepakati?" class="w-full resize-y bg-transparent text-sm leading-7 outline-none placeholder:text-muted-foreground/70">{meeting?.decisions ?? ''}</textarea></section>
                <section class="space-y-4 border-t border-border/60 pt-7">
                    <h2 class="text-lg font-semibold">Tindak lanjut</h2>
                    {#each meeting?.action_items ?? [] as item, i (item.id)}
                        <div class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_10rem_9rem]"><input type="hidden" name={`action_items[${i}][id]`} value={item.id} /><Input name={`action_items[${i}][description]`} value={item.description} aria-label="Tindak lanjut" class="h-8 text-sm" /><PersonSelect name={`action_items[${i}][assignee_id]`} value={String(item.assignee_id ?? '')} {members} emptyOption={{ value: '', label: 'Tanpa PIC' }} /><Input name={`action_items[${i}][due_date]`} type="date" value={item.due_date?.slice(0, 10) ?? ''} aria-label="Tenggat" class="h-8 text-sm" /></div>
                    {/each}
                    {#each newActionItems as row (row)}
                        {@const index = (meeting?.action_items.length ?? 0) + row}
                        <div class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_10rem_9rem]"><Input name={`action_items[${index}][description]`} placeholder="Tindak lanjut…" aria-label="Tindak lanjut baru" class="h-8 text-sm" /><PersonSelect name={`action_items[${index}][assignee_id]`} value="" {members} emptyOption={{ value: '', label: 'Tanpa PIC' }} /><Input name={`action_items[${index}][due_date]`} type="date" aria-label="Tenggat" class="h-8 text-sm" /></div>
                    {/each}
                    <Button variant="ghost" size="sm" class="px-2" onclick={() => newActionItems = [...newActionItems, newActionItems.length]}>+ Tambah tindak lanjut</Button>
                </section>
            </div>
            <div class="mt-10 flex justify-end border-t border-border/60 pt-5"><Button type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan meeting'}</Button></div>
        {/snippet}
    </Form>
</div>
