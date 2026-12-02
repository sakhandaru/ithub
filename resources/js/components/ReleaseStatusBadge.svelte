<script lang="ts">
    let { status }: { status: string } = $props();

    const labels: Record<string, string> = { planned: 'Direncanakan', active: 'Aktif', deploy: 'Deploy', canceled: 'Dibatalkan' };
    const colors: Record<string, string> = {
        planned: 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
        active: 'border-indigo-300 bg-indigo-50 text-indigo-800 dark:border-indigo-800 dark:bg-indigo-950/40 dark:text-indigo-300',
        deploy: 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
        canceled: 'border-rose-300 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
    };
    const dots: Record<string, string> = { planned: 'bg-amber-500', active: 'bg-indigo-500', deploy: 'bg-emerald-500', canceled: 'bg-rose-500' };
</script>

<span class={`inline-flex min-h-6 items-center gap-1.5 rounded-full border px-2 py-0.5 text-xs font-medium ${colors[status] ?? 'border-border/70 bg-background text-foreground'}`}>
    <span class={`size-1.5 rounded-full ${dots[status] ?? 'bg-muted-foreground'}`} aria-hidden="true"></span>
    {labels[status] ?? status}
</span>
