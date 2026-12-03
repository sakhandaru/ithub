<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import TaskController from '@/actions/App/Http/Controllers/TaskController';
    import { Dialog, DialogClose, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
    import { Input } from '@/components/ui/input';
    import { toUrl } from '@/lib/utils';

    let { open = $bindable(false), onNavigate }: { open?: boolean; onNavigate?: () => void } = $props();
    let search = $state('');
    const unitContext = $derived(page.props.unitContext);
    const creatableProjects = $derived(page.props.projectContext.available.filter((project) => project.can_create_task));
    const matchingProjects = $derived(creatableProjects.filter((project) => `${project.name} ${project.identifier}`.toLocaleLowerCase('id-ID').includes(search.toLocaleLowerCase('id-ID'))));
</script>

<Dialog bind:open onOpenChange={(value) => { open = value; if (value) search = ''; }}>
    <DialogContent overlayClass="bg-black/25" class="flex max-h-[min(70vh,28rem)] w-[min(24rem,calc(100vw-2rem))] max-w-none flex-col gap-0 overflow-hidden rounded-xl border-border/80 p-0 shadow-xl">
        <div class="flex items-center justify-between gap-2 px-3 pb-1 pt-3">
            <DialogTitle class="text-xs font-medium text-muted-foreground">Pilih Project</DialogTitle>
            <DialogDescription class="sr-only">Pilih Project untuk Task baru.</DialogDescription>
            <DialogClose aria-label="Tutup pilihan Project" class="flex size-8 items-center justify-center rounded text-muted-foreground hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring">×</DialogClose>
        </div>
        {#if creatableProjects.length > 0}
            <div class="border-b border-border/70 px-2 pb-2">
                <Input type="search" aria-label="Cari Project" placeholder="Cari Project…" bind:value={search} class="h-9 border-0 bg-transparent px-2 shadow-none focus-visible:border-0 focus-visible:ring-0" autofocus />
            </div>
        {/if}
        <div class="min-h-0 overflow-y-auto p-1.5">
            {#each matchingProjects as project (project.id)}
                <Link href={toUrl(TaskController.index({ workspace: project.workspace_id, project: project.id }, { query: { create: '1' } }))} class="flex min-h-11 items-center gap-3 rounded-md px-2.5 text-sm hover:bg-accent focus-visible:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" onclick={() => { open = false; onNavigate?.(); }}>
                    <span class="shrink-0 text-base" aria-hidden="true">{project.icon}</span>
                    <span class="min-w-0 flex-1 truncate">{project.name}</span>
                    <span class="shrink-0 text-xs text-muted-foreground">{project.identifier}</span>
                </Link>
            {:else}
                <p class="px-2.5 py-6 text-center text-sm text-muted-foreground">{creatableProjects.length ? 'Project tidak ditemukan.' : unitContext.active ? 'Belum ada Project yang bisa kamu buatkan Task di Unit ini.' : 'Pilih Unit terlebih dahulu untuk membuat Task.'}</p>
            {/each}
        </div>
    </DialogContent>
</Dialog>
