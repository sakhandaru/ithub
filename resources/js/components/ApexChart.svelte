<script lang="ts">
    import { onMount } from 'svelte';

    type ChartOptions = Record<string, unknown>;
    type ChartInstance = { render: () => Promise<unknown>; destroy: () => void; updateOptions: (options: ChartOptions) => Promise<unknown> };

    let { options, series, class: className = '' }: { options: ChartOptions; series?: unknown[]; class?: string } = $props();
    let element: HTMLDivElement;
    let chart: ChartInstance | null = null;

    onMount(() => {
        let disposed = false;
        let observer: IntersectionObserver | null = null;
        const loadChart = async (): Promise<void> => {
            const { default: ApexCharts } = await import('apexcharts');
            if (disposed) return;

            const ChartConstructor = ApexCharts as unknown as new (element: HTMLDivElement, options: ChartOptions) => ChartInstance;
            chart = new ChartConstructor(element, { ...options, ...(series ? { series } : {}) });
            void chart.render();
        };

        if ('IntersectionObserver' in window) {
            observer = new IntersectionObserver(([entry]) => {
                if (entry.isIntersecting) {
                    observer?.disconnect();
                    observer = null;
                    void loadChart();
                }
            }, { rootMargin: '200px' });
            observer.observe(element);
        } else {
            void loadChart();
        }

        return () => {
            disposed = true;
            observer?.disconnect();
            chart?.destroy();
        };
    });

    $effect(() => {
        if (chart) {
            void chart.updateOptions({ ...options, ...(series ? { series } : {}) });
        }
    });
</script>

<div bind:this={element} class={`min-h-44 ${className}`} aria-hidden="true"></div>
