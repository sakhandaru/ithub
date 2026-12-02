<script lang="ts">
    import PersonChip from '@/components/PersonChip.svelte';
    import type { User } from '@/types';

    let {
        user,
        showEmail = false,
    }: {
        user: User;
        showEmail?: boolean;
    } = $props();

</script>

<div class="grid min-w-0 flex-1 text-left text-sm leading-tight">
    <PersonChip user={user} size="size-6" class="max-w-full" />
    {#if showEmail}
        <span class="truncate text-xs text-muted-foreground">{user.email}</span>
    {/if}
</div>
