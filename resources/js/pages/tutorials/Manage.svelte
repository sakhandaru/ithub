<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import { Button } from '@/components/ui/button';
    import TutorialController from '@/actions/App/Http/Controllers/TutorialController';
    import { create, edit } from '@/routes/guide/manage';
    import { show } from '@/routes/guide/tutorials';
    import { toUrl } from '@/lib/utils';

    type Tutorial = { id: string; title: string; slug: string; summary: string | null; is_published: boolean; chapters_count: number; updated_at: string };
    let { tutorials }: { tutorials: Tutorial[] } = $props();
</script>

<AppHead title="Kelola Tutorial" />
<div class="mx-auto flex min-w-0 w-full max-w-7xl flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader breadcrumbs={[{ label: 'Panduan', href: toUrl(TutorialController.guide()), icon: 'none' }, { label: 'Kelola Tutorial' }]}>
        {#snippet actions()}
            <Button size="sm" asChild>{#snippet children(props)}<Link href={toUrl(create())} {...props}>Buat tutorial</Link>{/snippet}</Button>
        {/snippet}
    </PageHeader>

    <main class="min-w-0">
        <div class="mb-4">
            <h1 class="text-lg font-semibold tracking-tight">Tutorial</h1>
            <p class="mt-1 text-sm text-muted-foreground">Kelola tutorial dan susunan chapter untuk seluruh pengguna.</p>
        </div>

        {#if tutorials.length > 0}
            <ul class="divide-y divide-border/70 border-y border-border/70">
                {#each tutorials as tutorial (tutorial.id)}
                    <li class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="truncate text-sm font-medium">{tutorial.title}</h2>
                                <span class="rounded border px-2 py-0.5 text-xs {tutorial.is_published ? 'border-emerald-600/30 bg-emerald-600/10 text-emerald-700 dark:text-emerald-300' : 'border-border bg-muted text-muted-foreground'}">{tutorial.is_published ? 'Terbit' : 'Draft'}</span>
                            </div>
                            <p class="mt-1 line-clamp-1 text-sm text-muted-foreground">{tutorial.summary || 'Belum ada ringkasan.'}</p>
                            <p class="mt-2 text-xs text-muted-foreground">{tutorial.chapters_count} chapter · Diperbarui {tutorial.updated_at.slice(0, 10)}</p>
                        </div>
                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            {#if tutorial.is_published}
                                <Button size="sm" variant="ghost" asChild>{#snippet children(props)}<Link href={toUrl(show(tutorial.slug))} {...props}>Lihat</Link>{/snippet}</Button>
                            {/if}
                            <Button size="sm" variant="outline" asChild>{#snippet children(props)}<Link href={toUrl(edit(tutorial.slug))} {...props}>Edit</Link>{/snippet}</Button>
                            <Form {...TutorialController.destroy.form(tutorial.slug)} onsubmit={(event) => { if (!window.confirm(`Hapus tutorial “${tutorial.title}” beserta semua chapter dan progresnya?`)) event.preventDefault(); }}>
                                {#snippet children({ processing })}
                                    <Button size="sm" variant="ghost" class="text-destructive hover:text-destructive" type="submit" disabled={processing}>{processing ? 'Menghapus…' : 'Hapus'}</Button>
                                {/snippet}
                            </Form>
                        </div>
                    </li>
                {/each}
            </ul>
        {:else}
            <div class="rounded-lg border border-dashed border-border p-8 text-center">
                <h2 class="text-sm font-medium">Belum ada tutorial</h2>
                <p class="mt-1 text-sm text-muted-foreground">Buat tutorial pertama dan susun materinya menjadi beberapa chapter.</p>
                <Button class="mt-4" size="sm" asChild>{#snippet children(props)}<Link href={toUrl(create())} {...props}>Buat tutorial</Link>{/snippet}</Button>
            </div>
        {/if}
    </main>
</div>
