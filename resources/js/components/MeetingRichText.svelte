<script lang="ts">
    import { onMount } from 'svelte';
    import { Editor, type JSONContent } from '@tiptap/core';
    import StarterKit from '@tiptap/starter-kit';
    import Placeholder from '@tiptap/extension-placeholder';
    import { Button } from '@/components/ui/button';

    let { name = 'discussion', value = '', readonly = false, ariaLabel = 'Notulen meeting', placeholder = 'Mulai tulis notulen di sini…' }: { name?: string; value?: string; readonly?: boolean; ariaLabel?: string; placeholder?: string } = $props();
    let element: HTMLDivElement;
    let editor: Editor | null = null;
    let serialized = $state(JSON.stringify(initialContent()));
    let revision = $state(0);

    function initialContent(): JSONContent {
        if (value) {
            try {
                const parsed = JSON.parse(value) as JSONContent;
                if (parsed.type === 'doc' && Array.isArray(parsed.content)) return parsed;
            } catch {}
        }

        return { type: 'doc', content: value ? value.split('\n').map((line) => ({ type: 'paragraph', content: line ? [{ type: 'text', text: line }] : [] })) : [{ type: 'paragraph' }] };
    }

    onMount(() => {
        editor = new Editor({
            element,
            extensions: [StarterKit, Placeholder.configure({ placeholder })],
            content: initialContent(),
            editable: !readonly,
            editorProps: { attributes: { class: `meeting-tiptap ${readonly ? 'py-2' : 'meeting-tiptap-editable min-h-48 py-4'} px-1 text-sm leading-7 outline-none sm:text-base` } },
            onUpdate: ({ editor: activeEditor }) => { serialized = JSON.stringify(activeEditor.getJSON()); },
            onTransaction: () => { revision += 1; },
        });
        serialized = JSON.stringify(editor.getJSON());
        return () => editor?.destroy();
    });

    function active(type: string, attributes?: Record<string, unknown>): boolean {
        void revision;
        return editor?.isActive(type, attributes) ?? false;
    }
</script>

{#if !readonly}
    <div class="flex flex-wrap items-center gap-1 border-b border-border/70 py-2" role="toolbar" aria-label="Format notulen">
        <Button variant="ghost" size="sm" class={active('paragraph') ? 'bg-accent' : ''} aria-label="Paragraf" aria-pressed={active('paragraph')} onclick={() => editor?.chain().focus().setParagraph().run()}>Teks</Button>
        <Button variant="ghost" size="sm" class={active('heading', { level: 2 }) ? 'bg-accent' : ''} aria-label="Judul bagian" aria-pressed={active('heading', { level: 2 })} onclick={() => editor?.chain().focus().toggleHeading({ level: 2 }).run()}>Judul</Button>
        <span class="mx-1 h-5 w-px bg-border" aria-hidden="true"></span>
        <Button variant="ghost" size="sm" class={active('bold') ? 'bg-accent' : ''} aria-label="Tebal" aria-pressed={active('bold')} onclick={() => editor?.chain().focus().toggleBold().run()}><strong>B</strong></Button>
        <Button variant="ghost" size="sm" class={active('italic') ? 'bg-accent' : ''} aria-label="Miring" aria-pressed={active('italic')} onclick={() => editor?.chain().focus().toggleItalic().run()}><em>I</em></Button>
        <span class="mx-1 h-5 w-px bg-border" aria-hidden="true"></span>
        <Button variant="ghost" size="sm" class={active('bulletList') ? 'bg-accent' : ''} aria-label="Daftar berpoin" aria-pressed={active('bulletList')} onclick={() => editor?.chain().focus().toggleBulletList().run()}>• Daftar</Button>
        <Button variant="ghost" size="sm" class={active('orderedList') ? 'bg-accent' : ''} aria-label="Daftar bernomor" aria-pressed={active('orderedList')} onclick={() => editor?.chain().focus().toggleOrderedList().run()}>1. Daftar</Button>
        <Button variant="ghost" size="sm" class={active('blockquote') ? 'bg-accent' : ''} aria-label="Kutipan" aria-pressed={active('blockquote')} onclick={() => editor?.chain().focus().toggleBlockquote().run()}>Kutipan</Button>
    </div>
    <input type="hidden" {name} value={serialized} />
{/if}
<div bind:this={element} aria-label={ariaLabel}></div>

<style>
    :global(.meeting-tiptap p) { margin: 0.4rem 0; }
    :global(.meeting-tiptap h2) { margin: 1.25rem 0 0.5rem; font-size: 1.3rem; font-weight: 650; line-height: 1.35; }
    :global(.meeting-tiptap ul) { list-style: disc; padding-left: 1.5rem; }
    :global(.meeting-tiptap ol) { list-style: decimal; padding-left: 1.5rem; }
    :global(.meeting-tiptap blockquote) { border-left: 2px solid var(--border); padding-left: 1rem; color: var(--muted-foreground); }
    :global(.meeting-tiptap-editable p.is-editor-empty:first-child::before) { content: attr(data-placeholder); color: var(--muted-foreground); pointer-events: none; float: left; height: 0; }
</style>
