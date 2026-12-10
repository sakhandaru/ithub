<script lang="ts">
    import { untrack } from 'svelte';
    import { Form, Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import MeetingRichText from '@/components/MeetingRichText.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import { Button } from '@/components/ui/button';
    import TutorialController from '@/actions/App/Http/Controllers/TutorialController';
    import { toUrl } from '@/lib/utils';

    type Chapter = { id?: string; title: string; content: string; key: number };
    type ExistingTutorial = { id: string; slug: string; title: string; summary: string | null; is_published: boolean; chapters: Array<{ id: string; title: string; content: string }> };
    let { tutorial = null }: { tutorial: ExistingTutorial | null } = $props();
    let isPublished = $state(untrack(() => tutorial?.is_published ?? false));
    let nextKey = untrack(() => tutorial?.chapters.length ?? 1);
    let chapters = $state<Chapter[]>(untrack(() => tutorial
        ? tutorial.chapters.map((chapter, index) => ({ ...chapter, key: index }))
        : [{ title: '', content: '', key: 0 }]));
    const blankDocument = '{"type":"doc","content":[{"type":"paragraph"}]}';
    const endpoint = $derived(tutorial
        ? TutorialController.update.form(tutorial.slug)
        : TutorialController.store.form());

    function addChapter(): void {
        chapters = [...chapters, { title: '', content: blankDocument, key: nextKey++ }];
    }

    function removeChapter(index: number): void {
        if (chapters.length > 1) chapters = chapters.filter((_, chapterIndex) => chapterIndex !== index);
    }

    function moveChapter(index: number, offset: -1 | 1): void {
        const destination = index + offset;
        if (destination < 0 || destination >= chapters.length) return;
        const reordered = [...chapters];
        [reordered[index], reordered[destination]] = [reordered[destination], reordered[index]];
        chapters = reordered;
    }
</script>

<AppHead title={tutorial ? `Edit ${tutorial.title}` : 'Buat Tutorial'} />
<div class="mx-auto flex min-w-0 w-full max-w-5xl flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader breadcrumbs={[{ label: 'Panduan', href: toUrl(TutorialController.guide()), icon: 'none' }, { label: 'Kelola Tutorial', href: toUrl(TutorialController.manage()) }, { label: tutorial ? 'Edit Tutorial' : 'Tutorial Baru' }]}>
        {#snippet actions()}
            <Button variant="ghost" size="sm" asChild>{#snippet children(props)}<Link href={toUrl(TutorialController.manage())} {...props}>Batal</Link>{/snippet}</Button>
            <Button type="submit" form="tutorial-editor" size="sm">Simpan tutorial</Button>
        {/snippet}
    </PageHeader>

    <Form id="tutorial-editor" {...endpoint} class="min-w-0" resetOnSuccess>
        {#snippet children({ errors, processing })}
            <label class="block">
                <span class="sr-only">Judul tutorial</span>
                <input name="title" value={tutorial?.title ?? ''} required maxlength="180" placeholder="Nama tutorial" class="w-full bg-transparent text-3xl font-semibold tracking-tight outline-none placeholder:text-muted-foreground/50 focus-visible:ring-0 sm:text-4xl" />
            </label>
            {#if errors.title}<p class="mt-2 text-sm text-destructive">{errors.title}</p>{/if}
            <label class="mt-3 block">
                <span class="sr-only">Ringkasan tutorial</span>
                <textarea name="summary" rows="2" maxlength="2000" placeholder="Ringkasan singkat untuk pembaca" class="w-full resize-y bg-transparent text-sm leading-6 outline-none placeholder:text-muted-foreground/60 focus-visible:ring-2 focus-visible:ring-ring">{tutorial?.summary ?? ''}</textarea>
            </label>
            {#if errors.summary}<p class="mt-1 text-sm text-destructive">{errors.summary}</p>{/if}

            <label class="mt-4 flex min-h-11 w-fit cursor-pointer items-center gap-2 text-sm">
                <input type="checkbox" checked={isPublished} onchange={(event) => isPublished = event.currentTarget.checked} class="size-4 accent-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" />
                Terbitkan untuk semua pengguna
            </label>
            <input type="hidden" name="is_published" value={isPublished ? '1' : '0'} />

            <div class="mt-7 border-t border-border/70 pt-5">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div><h2 class="text-sm font-semibold">Chapter</h2><p class="mt-1 text-sm text-muted-foreground">Susun materi dengan tombol naik dan turun. Konten mendukung format teks dan daftar.</p></div>
                    <Button type="button" variant="outline" size="sm" onclick={addChapter}>Tambah chapter</Button>
                </div>
                {#if errors.chapters}<p class="mt-3 text-sm text-destructive">{errors.chapters}</p>{/if}

                <div class="mt-4 space-y-5">
                    {#each chapters as chapter, index (chapter.key)}
                        <section class="min-w-0 rounded-lg border border-border/70 bg-card p-4 sm:p-5" aria-labelledby={`chapter-title-${chapter.key}`}>
                            <div class="flex items-start gap-3">
                                <span class="mt-2 text-xs font-medium text-muted-foreground">{index + 1}</span>
                                <div class="min-w-0 flex-1">
                                    {#if chapter.id}<input type="hidden" name={`chapters[${index}][id]`} value={chapter.id} />{/if}
                                    <label class="block">
                                        <span class="sr-only" id={`chapter-title-${chapter.key}`}>Judul chapter {index + 1}</span>
                                        <input name={`chapters[${index}][title]`} value={chapter.title} required maxlength="180" placeholder={`Judul chapter ${index + 1}`} class="w-full bg-transparent text-lg font-medium outline-none placeholder:text-muted-foreground/50 focus-visible:ring-2 focus-visible:ring-ring" />
                                    </label>
                                    {#if errors[`chapters.${index}.title`]}<p class="mt-1 text-sm text-destructive">{errors[`chapters.${index}.title`]}</p>{/if}
                                </div>
                                <div class="flex shrink-0 items-center gap-1">
                                    <Button type="button" variant="ghost" size="icon" class="size-9" aria-label={`Naikkan chapter ${index + 1}`} disabled={index === 0} onclick={() => moveChapter(index, -1)}>↑</Button>
                                    <Button type="button" variant="ghost" size="icon" class="size-9" aria-label={`Turunkan chapter ${index + 1}`} disabled={index === chapters.length - 1} onclick={() => moveChapter(index, 1)}>↓</Button>
                                    <Button type="button" variant="ghost" size="icon" class="size-9 text-destructive hover:text-destructive" aria-label={`Hapus chapter ${index + 1}`} disabled={chapters.length === 1} onclick={() => removeChapter(index)}>×</Button>
                                </div>
                            </div>
                            <div class="mt-3 border-t border-border/60 pt-2">
                                <MeetingRichText name={`chapters[${index}][content]`} value={chapter.content || blankDocument} ariaLabel={`Konten chapter ${index + 1}`} placeholder="Tulis materi chapter ini…" />
                                {#if errors[`chapters.${index}.content`]}<p class="mt-2 text-sm text-destructive">{errors[`chapters.${index}.content`]}</p>{/if}
                            </div>
                        </section>
                    {/each}
                </div>
            </div>

            <div class="mt-6 flex justify-end border-t border-border/70 pt-4">
                <Button type="submit" disabled={processing}>{processing ? 'Menyimpan…' : tutorial ? 'Simpan perubahan' : 'Simpan tutorial'}</Button>
            </div>
        {/snippet}
    </Form>
</div>
