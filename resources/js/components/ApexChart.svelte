<script lang="ts">
    import { onMount } from 'svelte';

    type ChartOptions = Record<string, unknown>;
    type ChartInstance = { render: () => Promise<unknown>; destroy: () => void; updateOptions: (options: ChartOptions) => Promise<unknown> };

    let { options, series, class: className = '' }: { options: ChartOptions; series?: unknown[]; class?: string } = $props();
    let element: HTMLDivElement;
    let chart: ChartInstance | null = null;

    onMount(() => {
        let disposed = false;
        void import('apexcharts').then(({ default: ApexCharts }) => {
            if (disposed) {
                return;
            }
            const ChartConstructor = ApexCharts as unknown as new (element: HTMLDivElement, options: ChartOptions) => ChartInstance;
            chart = new ChartConstructor(element, { ...options, ...(series ? { series } : {}) });
            void chart.render();
        });

        return () => {
            disposed = true;
            chart?.destroy();
        };
    });

    $effect(() => {
        if (chart) {
            void chart.updateOptions({ ...options, ...(series ? { series } : {}) });
        }
    });
</script>

<div bind:this={element} class={className} aria-hidden="true"></div>
