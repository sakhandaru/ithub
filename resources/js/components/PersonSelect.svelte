<script lang="ts">
    import PersonChip from '@/components/PersonChip.svelte';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';

    type Person = { id: number; name: string; email?: string | null; avatar?: string | null };
    type Option = { value: string; label: string };

    let {
        value = $bindable(''),
        members,
        placeholder = 'Pilih anggota',
        leadingOption,
        emptyOption,
        id,
        name,
        size = 'size-5',
        subtle = false,
        class: className = '',
    }: {
        value?: string;
        members: Person[];
        placeholder?: string;
        leadingOption?: Option;
        emptyOption?: Option;
        id?: string;
        name?: string;
        size?: 'size-4' | 'size-5' | 'size-6' | 'size-8';
        subtle?: boolean;
        class?: string;
    } = $props();

    const selectedMember = $derived(members.find((member) => String(member.id) === value));
</script>

<Select bind:value>
    <SelectTrigger {id} class={`h-8 w-full rounded-md ${subtle ? 'border border-border/50 bg-muted/40 hover:bg-muted/70 focus-visible:ring-2 focus-visible:ring-ring' : 'border border-border/70 bg-surface-2/70 focus:ring-2 focus:ring-ring'} px-3 text-xs shadow-none ${className}`}>
        {#if selectedMember}
            <PersonChip user={selectedMember} {size} />
        {:else if leadingOption && value === leadingOption.value}
            {leadingOption.label}
        {:else if emptyOption && value === emptyOption.value}
            {emptyOption.label}
        {:else}
            <span class="text-muted-foreground">{placeholder}</span>
        {/if}
    </SelectTrigger>
    <SelectContent>
        {#if leadingOption}<SelectItem value={leadingOption.value}>{leadingOption.label}</SelectItem>{/if}
        {#if emptyOption}<SelectItem value={emptyOption.value}>{emptyOption.label}</SelectItem>{/if}
        {#each members as member (member.id)}
            <SelectItem value={String(member.id)}><PersonChip user={member} {size} /></SelectItem>
        {/each}
    </SelectContent>
</Select>
{#if name}<input type="hidden" {name} value={value} />{/if}
