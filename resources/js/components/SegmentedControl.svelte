<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Component } from 'svelte';

    type IconComponent = Component<any>;
    export type SegmentedControlItem = { key: string; label: string; href?: string; icon?: IconComponent };

    let { items, active, ariaLabel, onChange, iconOnly = false, class: className = '' }: { items: SegmentedControlItem[]; active: string; ariaLabel: string; onChange?: (key: string) => void; iconOnly?: boolean; class?: string } = $props();

    const itemClass = (item: SegmentedControlItem): string => {
        const activeClass = active === item.key ? 'bg-muted font-medium text-foreground' : 'text-muted-foreground';
        const sizeClass = iconOnly ? active === item.key ? 'size-5' : 'size-6' : 'h-6 px-2 text-xs';

        return `inline-flex min-w-0 items-center justify-center rounded-sm whitespace-nowrap text-sm transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:z-10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring ${sizeClass} ${activeClass}`;
    };
</script>

<div class={`inline-grid h-7 shrink-0 grid-flow-col auto-cols-fr items-center gap-0.5 rounded-md border border-border/80 bg-background p-0.5 ${className}`} role="group" aria-label={ariaLabel}>
    {#each items as item (item.key)}
        {@const classes = itemClass(item)}
        {#if item.href}
            <Link href={item.href} aria-label={item.label} title={item.label} aria-current={active === item.key ? 'page' : undefined} class={classes}>
                {#if item.icon}<item.icon class={active === item.key ? 'size-4' : 'size-3.5'} aria-hidden="true" />{/if}
                {#if !iconOnly}<span>{item.label}</span>{/if}
            </Link>
        {:else}
            <button type="button" aria-pressed={active === item.key} class={classes} onclick={() => onChange?.(item.key)}>
                {#if item.icon}<item.icon class={iconOnly && active === item.key ? 'size-4' : 'size-3.5'} aria-hidden="true" />{/if}
                {#if !iconOnly}<span>{item.label}</span>{/if}
            </button>
        {/if}
    {/each}
</div>
