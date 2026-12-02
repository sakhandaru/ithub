<script lang="ts">
    import type { Snippet } from 'svelte';
    import PageHeader from '@/components/PageHeader.svelte';

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

</script>

<div class="flex min-w-0 flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader
        breadcrumbs={[{ label: 'Setelan' }]}
    />

    <main class="min-w-0 space-y-5">
        {@render children?.()}
    </main>
</div>
