<script lang="ts">
    import ChevronDown from 'carbon-icons-svelte/lib/ChevronDown.svelte';
    import Hashtag from 'carbon-icons-svelte/lib/Hashtag.svelte';
    import { Button } from '@/components/ui/button';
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
    <Button type="button" variant="outline" class="h-9 w-fit max-w-full min-w-0 justify-between gap-3 border-border/50 bg-muted/40 px-2 text-sm font-normal hover:bg-muted/70" aria-expanded={open} onclick={() => { open = !open; if (!open) search = ''; }}>
        <span class="truncate">{summary || 'Pilih atau buat tag'}</span>
        <ChevronDown class={`size-4 shrink-0 text-muted-foreground transition-transform ${open ? 'rotate-180' : ''}`} aria-hidden="true" />
    </Button>
    <input type="hidden" name="new_label" value={newLabel.trim()} />
    {#each selectedIds as labelId (labelId)}<input type="hidden" name="label_ids[]" value={labelId} />{/each}
</div>

{#if open}
    <div class="grid gap-2 rounded-md bg-muted/35 p-2 sm:ml-[150px]">
        <Input bind:value={search} aria-label="Cari tag Project" placeholder="Cari tag…" class="h-8 border-border/50 bg-background text-sm" />
        <div class="grid max-h-36 gap-0.5 overflow-y-auto" role="group" aria-label="Tag Project">
            {#each filteredLabels as label (label.id)}
                <label class="flex min-h-8 cursor-pointer items-center gap-2 rounded px-1.5 text-sm hover:bg-muted/70">
                    <input type="checkbox" checked={selectedIds.includes(label.id)} onchange={() => toggleLabel(label.id)} class="size-4 shrink-0 rounded border-input text-primary focus-visible:ring-2 focus-visible:ring-ring" />
                    <span class="truncate">{label.name}</span>
                </label>
            {:else}
                <p class="px-2 py-2 text-xs text-muted-foreground">{labels.length ? 'Tidak ada tag yang cocok.' : 'Belum ada tag di Project ini.'}</p>
            {/each}
        </div>
        <div class="grid gap-1 border-t border-border/60 pt-2">
            <label for="create-task-new-label" class="text-xs font-medium text-muted-foreground">Buat tag baru</label>
            <Input id="create-task-new-label" bind:value={newLabel} maxlength={60} placeholder="Nama tag baru" class="h-8 border-border/50 bg-background text-sm" />
        </div>
    </div>
{/if}
