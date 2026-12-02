<script lang="ts">
    import UserAvatar from '@/components/UserAvatar.svelte';

    type Person = { name: string; avatar?: string | null } | null;

    let {
        user,
        size = 'size-5',
        emptyLabel = 'Belum ada PIC',
        class: className = '',
    }: {
        user: Person;
        size?: 'size-4' | 'size-5' | 'size-6' | 'size-8';
        emptyLabel?: string;
        class?: string;
    } = $props();
</script>

{#if user}
    <span class={`inline-flex min-w-0 max-w-full items-center gap-1.5 rounded-full border border-border/70 pl-1.5 pr-2.5 py-1 text-xs leading-4 text-muted-foreground ${className}`} title={user.name}>
        <UserAvatar user={user} {size} label={false} />
        <span class="truncate">{user.name}</span>
    </span>
{:else}
    <span class={`inline-flex min-h-7 items-center rounded-full border border-dashed border-border/70 px-2.5 py-1 text-xs leading-4 text-muted-foreground ${className}`}>{emptyLabel}</span>
{/if}
