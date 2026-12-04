<script lang="ts">
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import PersonChip from '@/components/PersonChip.svelte';

    type Member = { id: number; name: string; avatar?: string | null };

    let {
        members,
        selectedIds = $bindable([]),
        name = 'mentioned_user_ids[]',
        label = 'Tandai anggota Project',
        editable = true,
    }: {
        members: Member[];
        selectedIds?: string[];
        name?: string;
        label?: string;
        editable?: boolean;
    } = $props();

    let open = $state(false);
    let search = $state('');
    const filteredMembers = $derived(members.filter((member) => member.name.toLowerCase().includes(search.trim().toLowerCase())));

    function toggleMember(id: number): void {
        const value = String(id);
        selectedIds = selectedIds.includes(value)
            ? selectedIds.filter((selectedId) => selectedId !== value)
            : [...selectedIds, value];
    }
</script>

<section class="grid gap-2 border-t border-border/70 pt-4" aria-label={label}>
    <div class="flex min-h-8 flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2 text-sm text-muted-foreground">
            <span>{label}</span>
            {#if selectedIds.length > 0}<span class="text-xs">{selectedIds.length}</span>{/if}
        </div>
        {#if editable}
            <Button type="button" variant="ghost" size="sm" class="h-8 px-2 text-muted-foreground" aria-expanded={open} onclick={() => { open = !open; if (!open) search = ''; }}>
                {open ? 'Selesai' : selectedIds.length > 0 ? 'Ubah' : 'Pilih orang'}
            </Button>
        {/if}
    </div>

    {#if selectedIds.length > 0}
        <div class="flex flex-wrap gap-x-3 gap-y-1.5">
            {#each members.filter((member) => selectedIds.includes(String(member.id))) as member (member.id)}
                <PersonChip user={member} size="size-5" class="text-xs" />
            {/each}
        </div>
    {:else}
        <p class="text-xs text-muted-foreground">Belum ada yang ditandai.</p>
    {/if}

    {#if open && editable}
        <div class="grid gap-2 rounded-md bg-muted/35 p-2">
            <Input bind:value={search} aria-label="Cari anggota Project" placeholder="Cari anggota…" class="h-8 border-border/50 bg-background text-sm" />
            <div class="grid max-h-36 gap-0.5 overflow-y-auto" role="group" aria-label="Anggota Project">
                {#each filteredMembers as member (member.id)}
                    <label class="flex min-h-8 cursor-pointer items-center gap-2 rounded px-1.5 text-sm hover:bg-muted/70">
                        <input type="checkbox" checked={selectedIds.includes(String(member.id))} onchange={() => toggleMember(member.id)} class="size-4 shrink-0 rounded border-input text-primary focus-visible:ring-2 focus-visible:ring-ring" />
                        <PersonChip user={member} size="size-5" class="min-w-0 text-sm" />
                    </label>
                {:else}
                    <p class="px-2 py-3 text-center text-xs text-muted-foreground">Tidak ada anggota yang cocok.</p>
                {/each}
            </div>
        </div>
    {/if}

    {#if editable}{#each selectedIds as memberId (memberId)}<input type="hidden" name={name} value={memberId} />{/each}{/if}
</section>
