<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import MeetingRichText from '@/components/MeetingRichText.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import { Button } from '@/components/ui/button';
    import TutorialController from '@/actions/App/Http/Controllers/TutorialController';
    import { complete, reopen } from '@/routes/guide/tutorials/chapters';
    import { show } from '@/routes/guide/tutorials';
    import { toUrl } from '@/lib/utils';

    type Chapter = { id: string; title: string; completed: boolean };
    type SelectedChapter = Chapter & { content: string };
    type Tutorial = { id: string; slug: string; title: string; summary: string | null; canManage: boolean; chapters: Chapter[]; selectedChapter: SelectedChapter };
    let { tutorial }: { tutorial: Tutorial } = $props();
    let currentIndex = $derived(tutorial.chapters.findIndex((chapter) => chapter.id === tutorial.selectedChapter.id));
    let completedCount = $derived(tutorial.chapters.filter((chapter) => chapter.completed).length);
    let completionEndpoint = $derived(tutorial.selectedChapter.completed
        ? reopen.form({ tutorial: tutorial.slug, chapter: tutorial.selectedChapter.id })
        : complete.form({ tutorial: tutorial.slug, chapter: tutorial.selectedChapter.id }));

    function chapterUrl(chapterId: string): string {
        return `${toUrl(show(tutorial.slug))}?chapter=${encodeURIComponent(chapterId)}`;
    }
</script>

<AppHead title={tutorial.title} />
<div class="mx-auto flex min-w-0 w-full max-w-7xl flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader breadcrumbs={[{ label: 'Panduan', href: toUrl(TutorialController.guide()), icon: 'none' }, { label: tutorial.title }]}>
        {#snippet actions()}
            {#if tutorial.canManage}
                <Button variant="outline" size="sm" asChild>{#snippet children(props)}<Link href={toUrl(TutorialController.manage())} {...props}>Kelola tutorial</Link>{/snippet}</Button>
            {/if}
        {/snippet}
    </PageHeader>

    <header class="max-w-3xl">
        <h1 class="text-2xl font-semibold tracking-tight">{tutorial.title}</h1>
        {#if tutorial.summary}<p class="mt-2 text-sm leading-6 text-muted-foreground">{tutorial.summary}</p>{/if}
        <p class="mt-3 text-xs text-muted-foreground">{completedCount} dari {tutorial.chapters.length} chapter selesai</p>
        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-muted" role="progressbar" aria-label="Progres tutorial" aria-valuemin="0" aria-valuemax={tutorial.chapters.length} aria-valuenow={completedCount}>
            <div class="h-full rounded-full bg-primary transition-[width]" style={`width: ${tutorial.chapters.length ? completedCount / tutorial.chapters.length * 100 : 0}%`}></div>
        </div>
    </header>

    <div class="grid min-w-0 gap-6 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-10">
        <aside class="min-w-0 lg:sticky lg:top-16 lg:h-fit" aria-label="Roadmap chapter">
            <h2 class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Roadmap</h2>
            <nav class="mt-3 flex gap-2 overflow-x-auto pb-2 lg:flex-col lg:overflow-visible lg:pb-0">
                {#each tutorial.chapters as chapter, index (chapter.id)}
                    <Link href={chapterUrl(chapter.id)} aria-current={chapter.id === tutorial.selectedChapter.id ? 'step' : undefined} class="flex min-h-11 min-w-44 shrink-0 items-center gap-3 rounded-md px-3 py-2 text-left text-sm transition-colors hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring lg:min-w-0 {chapter.id === tutorial.selectedChapter.id ? 'bg-muted font-medium text-foreground' : 'text-muted-foreground'}">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full border border-border text-xs {chapter.completed ? 'border-emerald-600 bg-emerald-600 text-white' : ''}" aria-label={chapter.completed ? 'Selesai' : `Chapter ${index + 1}`}>
                            {chapter.completed ? '✓' : index + 1}
                        </span>
                        <span class="min-w-0 truncate">{chapter.title}</span>
                    </Link>
                {/each}
            </nav>
        </aside>

        <main class="min-w-0 border-t border-border/70 pt-5 lg:border-t-0 lg:pt-0">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs font-medium text-muted-foreground">CHAPTER {currentIndex + 1} / {tutorial.chapters.length}</p>
                <Form {...completionEndpoint}>
                    {#snippet children({ processing })}
                        <Button type="submit" variant={tutorial.selectedChapter.completed ? 'outline' : 'secondary'} size="sm" disabled={processing}>
                            {processing ? 'Menyimpan…' : tutorial.selectedChapter.completed ? 'Tandai belum selesai' : 'Tandai selesai'}
                        </Button>
                    {/snippet}
                </Form>
            </div>
            <h2 class="mt-5 text-xl font-semibold tracking-tight">{tutorial.selectedChapter.title}</h2>
            <div class="mt-4 min-w-0 rounded-lg border border-border/70 bg-card px-4 py-3 sm:px-6">
                <MeetingRichText value={tutorial.selectedChapter.content} readonly ariaLabel={`Konten chapter ${currentIndex + 1}: ${tutorial.selectedChapter.title}`} />
            </div>
            <nav class="mt-6 flex items-center justify-between gap-3 border-t border-border/70 pt-4" aria-label="Navigasi chapter">
                {#if currentIndex > 0}
                    <Button variant="outline" size="sm" asChild>{#snippet children(props)}<Link href={chapterUrl(tutorial.chapters[currentIndex - 1].id)} {...props}>← Chapter sebelumnya</Link>{/snippet}</Button>
                {:else}<span></span>{/if}
                {#if currentIndex < tutorial.chapters.length - 1}
                    <Button size="sm" asChild>{#snippet children(props)}<Link href={chapterUrl(tutorial.chapters[currentIndex + 1].id)} {...props}>Chapter berikutnya →</Link>{/snippet}</Button>
                {/if}
            </nav>
        </main>
    </div>
</div>
