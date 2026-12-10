<script lang="ts">
    import Document from 'carbon-icons-svelte/lib/Document.svelte';
    import DocumentPdf from 'carbon-icons-svelte/lib/DocumentPdf.svelte';
    import Download from 'carbon-icons-svelte/lib/Download.svelte';
    import Image from 'carbon-icons-svelte/lib/Image.svelte';

    type Attachment = {
        id: string;
        original_name: string;
        mime_type: string;
        size: number;
        download_url: string;
        preview_url: string | null;
    };

    let { attachment }: { attachment: Attachment } = $props();
    const isImage = $derived(attachment.mime_type.startsWith('image/') && attachment.preview_url !== null);
    const isPdf = $derived(attachment.mime_type === 'application/pdf' && attachment.preview_url !== null);

    function formatSize(size: number): string {
        if (size < 1024) return `${size} B`;
        if (size < 1024 * 1024) return `${(size / 1024).toFixed(0)} KB`;

        return `${(size / (1024 * 1024)).toFixed(1)} MB`;
    }
</script>

<article class="min-w-0 overflow-hidden rounded-md border border-border/70 bg-background">
    {#if isImage && attachment.preview_url}
        <a href={attachment.preview_url} target="_blank" rel="noopener noreferrer" class="flex min-h-28 items-center justify-center bg-muted/20 p-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring" aria-label={`Lihat gambar ${attachment.original_name}`}>
            <img src={attachment.preview_url} alt={attachment.original_name} class="max-h-64 max-w-full rounded-sm object-contain" loading="lazy" />
        </a>
    {:else if isPdf && attachment.preview_url}
        <details>
            <summary class="flex min-h-10 cursor-pointer list-none items-center gap-2 px-3 py-2 text-sm hover:bg-muted/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring">
                <DocumentPdf class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                <span class="min-w-0 flex-1 truncate font-medium">{attachment.original_name}</span>
                <span class="text-xs text-muted-foreground">Pratinjau PDF</span>
            </summary>
            <iframe src={attachment.preview_url} title={`Pratinjau ${attachment.original_name}`} class="h-[min(70vh,42rem)] w-full border-t border-border/70 bg-background"></iframe>
        </details>
    {:else}
        <a href={attachment.download_url} class="flex min-h-14 min-w-0 items-center gap-3 px-3 py-2.5 hover:bg-muted/25 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring">
            <Document class="size-5 shrink-0 text-muted-foreground" aria-hidden="true" />
            <span class="min-w-0 flex-1"><span class="block truncate text-sm font-medium">{attachment.original_name}</span><span class="text-xs text-muted-foreground">{formatSize(attachment.size)}</span></span>
            <Download class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
        </a>
    {/if}

    {#if isImage}
        <div class="flex min-w-0 items-center gap-2 border-t border-border/70 px-3 py-2 text-xs">
            <Image class="size-3.5 shrink-0 text-muted-foreground" aria-hidden="true" />
            <span class="min-w-0 flex-1 truncate text-muted-foreground">{attachment.original_name} · {formatSize(attachment.size)}</span>
            <a href={attachment.download_url} class="shrink-0 text-primary hover:underline" aria-label={`Unduh ${attachment.original_name}`}><Download class="size-4" aria-hidden="true" /></a>
        </div>
    {/if}
</article>
