<script lang="ts">
    import ChevronDown from 'carbon-icons-svelte/lib/ChevronDown.svelte';
    import Hashtag from 'carbon-icons-svelte/lib/Hashtag.svelte';
    import { Button } from '@/components/ui/button';
    import { Dialog, DialogClose, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
    import { Input } from '@/components/ui/input';

    type LabelOption = { id: string; name: string };

    let {
        labels,
        selectedIds = $bindable([]),
        newLabel = $bindable(''),
    }: {
        labels: LabelOption[];
        selectedIds?: string[];
        newLabel?: string;
    } = $props();

    let open = $state(false);
    let search = $state('');
    const selectedLabels = $derived(labels.filter((label) => selectedIds.includes(label.id)));
    const filteredLabels = $derived(labels.filter((label) => label.name.toLocaleLowerCase('id-ID').includes(search.trim().toLocaleLowerCase('id-ID'))));
    const summary = $derived([
        ...selectedLabels.map((label) => label.name),
        ...(newLabel.trim() ? [`Baru: ${newLabel.trim()}`] : []),
    ].join(', '));

    function toggleLabel(id: string): void {
        selectedIds = selectedIds.includes(id)
            ? selectedIds.filter((selectedId) => selectedId !== id)
            : [...selectedIds, id];
    }
</script>

<div class="grid gap-2 sm:grid-cols-[150px_minmax(0,1fr)] sm:items-center">
    <span class="flex items-center gap-2 text-sm text-muted-foreground"><Hashtag class="size-4" aria-hidden="true" />Tag</span>
    <Button type="button" variant="outline" class="h-9 w-fit max-w-full min-w-0 justify-between gap-3 border-border/50 bg-muted/40 px-2 text-sm font-normal hover:bg-muted/70" aria-expanded={open} onclick={() => { search = ''; open = true; }}>
        <span class="truncate">{summary || 'Pilih atau buat tag'}</span>
        <ChevronDown class={`size-4 shrink-0 text-muted-foreground transition-transform ${open ? 'rotate-180' : ''}`} aria-hidden="true" />
    </Button>
    <input type="hidden" name="new_label" value={newLabel.trim()} />
    {#each selectedIds as labelId (labelId)}<input type="hidden" name="label_ids[]" value={labelId} />{/each}
</div>

<Dialog bind:open onOpenChange={(value) => { open = value; if (!value) search = ''; }}>
    <DialogContent overlayClass="bg-black/25" class="flex max-h-[min(70vh,24rem)] w-[min(22rem,calc(100vw-2rem))] max-w-none flex-col gap-0 overflow-hidden rounded-xl border-border/80 p-0 shadow-xl">
        <div class="flex items-center justify-between gap-2 px-3 pb-1 pt-3">
            <DialogTitle class="text-xs font-medium text-muted-foreground">Tag Project</DialogTitle>
            <DialogDescription class="sr-only">Pilih tag yang akan dipasang, atau buat tag baru untuk Task ini.</DialogDescription>
            <DialogClose aria-label="Tutup pemilih tag" class="flex size-6 items-center justify-center rounded text-muted-foreground hover:bg-accent hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">×</DialogClose>
        </div>
        <div class="border-b border-border/70 px-2 pb-2">
            <Input type="search" aria-label="Cari tag Project" placeholder="Cari tag…" bind:value={search} class="h-8 border-0 bg-transparent px-2 shadow-none focus-visible:border-0 focus-visible:ring-0" />
        </div>
        <div class="min-h-0 overflow-y-auto p-1.5">
            {#each filteredLabels as label (label.id)}
                <button type="button" role="checkbox" aria-checked={selectedIds.includes(label.id)} class="flex w-full items-center justify-between gap-3 rounded-md px-2.5 py-2 text-left text-sm hover:bg-accent focus-visible:bg-accent focus-visible:outline-none" onclick={() => toggleLabel(label.id)}>
                    <span class="min-w-0 truncate">{label.name}</span>
                    {#if selectedIds.includes(label.id)}<span class="size-2 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>{/if}
                </button>
            {:else}
                <p class="px-2.5 py-4 text-center text-sm text-muted-foreground">{labels.length ? 'Tidak ada tag yang cocok.' : 'Belum ada tag di Project ini.'}</p>
            {/each}
        </div>
        <div class="grid gap-1 border-t border-border/60 px-3 pb-3 pt-2">
            <label for="create-task-new-label" class="text-xs font-medium text-muted-foreground">Buat tag baru</label>
            <Input id="create-task-new-label" bind:value={newLabel} maxlength={60} placeholder="Nama tag baru" class="h-9 border-border/50 bg-background text-sm" />
        </div>
    </DialogContent>
</Dialog>
