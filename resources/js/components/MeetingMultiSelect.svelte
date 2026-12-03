<script lang="ts">
    import { onMount } from 'svelte';
    import Checkmark from 'carbon-icons-svelte/lib/Checkmark.svelte';
    import { Button } from '@/components/ui/button';
    import { Dialog, DialogClose, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
    import { Input } from '@/components/ui/input';
    import UserAvatar from '@/components/UserAvatar.svelte';

    type Option = { id: string | number; name: string; avatar?: string | null };
    let { label, name, options, selected = [], disabled = false, showAvatars = false }: { label: string; name: string; options: Option[]; selected?: Array<string | number>; disabled?: boolean; showAvatars?: boolean } = $props();
    let selectedIds = $state<string[]>([]);
    let open = $state(false);
    let search = $state('');

    onMount(() => { selectedIds = selected.map(String); });

    const selectedSet = $derived(new Set(selectedIds));
    const summary = $derived(options.filter((option) => selectedSet.has(String(option.id))).map((option) => option.name).join(', '));
    const filteredOptions = $derived(options.filter((option) => option.name.toLocaleLowerCase('id-ID').includes(search.toLocaleLowerCase('id-ID'))));

    function toggle(id: string): void {
        selectedIds = selectedIds.includes(id) ? selectedIds.filter((item) => item !== id) : [...selectedIds, id];
    }
</script>

<div class="grid min-w-0 grid-cols-[7rem_minmax(0,1fr)] items-center gap-3 text-sm">
    <span class="text-muted-foreground">{label}</span>
    <Button variant="outline" class="h-9 w-full max-w-xs min-w-0 justify-between px-3 text-left font-normal" {disabled} onclick={() => { search = ''; open = true; }}>
        <span class="truncate">{summary || `Pilih ${label.toLowerCase()}`}</span>
        <span class="ml-2 shrink-0 text-muted-foreground" aria-hidden="true">⌄</span>
    </Button>
    {#each selectedIds as id (id)}<input type="hidden" name={`${name}[]`} value={id} />{/each}
    {#if !disabled}<input type="hidden" name={`${name}_present`} value="1" />{/if}
</div>

<Dialog bind:open>
    <DialogContent overlayClass="bg-black/25" class="flex max-h-[min(70vh,24rem)] w-[min(22rem,calc(100vw-2rem))] max-w-none flex-col gap-0 overflow-hidden rounded-xl border-border/80 p-0 shadow-xl">
        <div class="flex items-center justify-between gap-2 px-3 pb-1 pt-3">
            <DialogTitle class="text-xs font-medium text-muted-foreground">{label}</DialogTitle>
            <DialogDescription class="sr-only">Pilih satu atau beberapa {label.toLowerCase()}.</DialogDescription>
            <DialogClose aria-label="Tutup pilihan" class="flex size-6 items-center justify-center rounded text-muted-foreground hover:bg-accent hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">×</DialogClose>
        </div>
        <div class="border-b border-border/70 px-2 pb-2">
            <Input type="search" aria-label={`Cari ${label.toLowerCase()}`} placeholder={`Cari ${label.toLowerCase()}…`} bind:value={search} class="h-8 border-0 bg-transparent px-2 shadow-none focus-visible:border-0 focus-visible:ring-0" />
        </div>
        <div class="min-h-0 overflow-y-auto p-1.5">
            {#each filteredOptions as option (option.id)}
                <button type="button" role="checkbox" aria-checked={selectedSet.has(String(option.id))} class="flex w-full items-center justify-between gap-3 rounded-md px-2.5 py-2 text-left text-sm hover:bg-accent focus-visible:bg-accent focus-visible:outline-none" onclick={() => toggle(String(option.id))}>
                    {#if showAvatars}<UserAvatar user={option} />{:else}<span class="min-w-0 truncate">{option.name}</span>{/if}
                    {#if selectedSet.has(String(option.id))}<Checkmark class="size-4 shrink-0" aria-hidden="true" />{/if}
                </button>
            {:else}
                <p class="px-2.5 py-6 text-center text-sm text-muted-foreground">{options.length ? 'Tidak ada hasil.' : 'Belum ada pilihan.'}</p>
            {/each}
        </div>
    </DialogContent>
</Dialog>
