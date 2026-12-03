<script lang="ts">
    type Tab = { id: string; label: string };

    let { tabs, value = $bindable(''), idPrefix, label }: { tabs: Tab[]; value?: string; idPrefix: string; label: string } = $props();

    function handleKeydown(event: KeyboardEvent): void {
        const currentIndex = tabs.findIndex((tab) => tab.id === value);
        let nextIndex = currentIndex;

        if (event.key === 'ArrowRight') nextIndex = (currentIndex + 1) % tabs.length;
        else if (event.key === 'ArrowLeft') nextIndex = (currentIndex - 1 + tabs.length) % tabs.length;
        else if (event.key === 'Home') nextIndex = 0;
        else if (event.key === 'End') nextIndex = tabs.length - 1;
        else return;

        event.preventDefault();
        value = tabs[nextIndex].id;
        document.getElementById(`${idPrefix}-tab-${value}`)?.focus();
    }
</script>

<div class="mb-3 inline-flex max-w-full gap-0.5 overflow-x-auto rounded-md border border-border/80 bg-muted/40 p-1" role="tablist" aria-label={label} tabindex="-1" onkeydown={handleKeydown}>
    {#each tabs as tab (tab.id)}
        <button id={`${idPrefix}-tab-${tab.id}`} type="button" role="tab" aria-selected={value === tab.id} aria-controls={`${idPrefix}-panel-${tab.id}`} tabindex={value === tab.id ? 0 : -1} class="min-h-7 shrink-0 rounded px-2.5 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring {value === tab.id ? 'bg-muted text-foreground' : 'text-muted-foreground hover:text-foreground'}" onclick={() => value = tab.id}>{tab.label}</button>
    {/each}
</div>
