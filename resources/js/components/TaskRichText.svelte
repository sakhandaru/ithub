<script lang="ts">
    import { onMount } from 'svelte';
    import { Editor, Mark, Node, type JSONContent } from '@tiptap/core';
    import StarterKit from '@tiptap/starter-kit';
    import Placeholder from '@tiptap/extension-placeholder';
    import { Button } from '@/components/ui/button';
import UserAvatar from '@/components/UserAvatar.svelte';

    type Member = { id: number; name: string; email: string; avatar?: string | null };
    type Attachment = { id: string; original_name: string; mime_type: string; size: number; download_url: string; preview_url: string | null };
    let { value = '', mentionedUsers = [], members = [], readonly = false, uploadFile, onUploadStateChange }: {
        value?: string;
        mentionedUsers?: Member[];
        members?: Member[];
        readonly?: boolean;
        uploadFile?: (file: File) => Promise<Attachment>;
        onUploadStateChange?: (uploading: boolean) => void;
    } = $props();

    let element: HTMLDivElement;
    let mentionContainer: HTMLDivElement;
    let editor: Editor | null = null;
    let serialized = $state('');
    let selectedMentionIds = $state<string[]>([]);
    let mentionMenuOpen = $state(false);
    let mentionQuery = $state('');
    let mentionFrom = 0;
    let mentionTo = 0;
    let mentionMenuTop = $state(0);
    let mentionMenuLeft = $state(0);
    let activeMentionIndex = $state(0);
    const filteredMembers = $derived(members.filter((member) => `${member.name} ${member.email}`.toLowerCase().includes(mentionQuery.toLowerCase())).slice(0, 8));
    let uploading = $state(false);
    let uploadError = $state('');

    const TaskMention = Mark.create({
        name: 'taskMention',
        addAttributes() {
            return { id: { default: null }, label: { default: null } };
        },
        parseHTML() {
            return [{ tag: 'span[data-task-mention]' }];
        },
        renderHTML({ HTMLAttributes }) {
            return ['span', { ...HTMLAttributes, 'data-task-mention': '', class: 'task-mention' }, 0];
        },
    });

    const TaskImage = Node.create({
        name: 'taskImage',
        inline: true,
        group: 'inline',
        atom: true,
        addAttributes() {
            return { src: { default: null }, alt: { default: '' }, attachmentId: { default: null } };
        },
        parseHTML() {
            return [{ tag: 'img[data-task-image]' }];
        },
        renderHTML({ HTMLAttributes }) {
            const src = String(HTMLAttributes.src ?? '');
            const safeSrc = /^\/workspaces\/[^/]+\/projects\/[^/]+\/tasks\/[^/]+\/attachments\/[^/]+\/preview$/.test(src) ? src : '';

            return ['img', { src: safeSrc, alt: String(HTMLAttributes.alt ?? ''), 'data-task-image': '', class: 'task-rich-image' }];
        },
    });

    const TaskFile = Node.create({
        name: 'taskFile',
        inline: true,
        group: 'inline',
        atom: true,
        addAttributes() {
            return { href: { default: null }, label: { default: 'Unduh file' }, attachmentId: { default: null } };
        },
        parseHTML() {
            return [{ tag: 'a[data-task-file]' }];
        },
        renderHTML({ HTMLAttributes }) {
            const href = String(HTMLAttributes.href ?? '');
            const safeHref = /^\/workspaces\/[^/]+\/projects\/[^/]+\/tasks\/[^/]+\/attachments\/[^/]+$/.test(href) ? href : '';

            return ['a', { href: safeHref, 'data-task-file': '', class: 'task-rich-file', target: '_blank', rel: 'noopener noreferrer' }, String(HTMLAttributes.label ?? 'Unduh file')];
        },
    });

    function initialContent(): JSONContent {
        let content: JSONContent = { type: 'doc', content: [{ type: 'paragraph' }] };
        if (value) {
            try {
                const parsed = JSON.parse(value) as JSONContent;
                if (parsed.type === 'doc' && Array.isArray(parsed.content)) {
                    content = parsed;
                } else {
                    content = { type: 'doc', content: value.split('\n').map((line) => ({ type: 'paragraph', content: line ? [{ type: 'text', text: line }] : [] })) };
                }
            } catch {
                content = { type: 'doc', content: value.split('\n').map((line) => ({ type: 'paragraph', content: line ? [{ type: 'text', text: line }] : [] })) };
            }
        }

        return content;
    }

    async function insertFiles(files: File[]): Promise<void> {
        if (!uploadFile || files.length === 0) return;
        uploading = true;
        onUploadStateChange?.(true);
        uploadError = '';

        try {
            for (const file of files) {
                const attachment = await uploadFile(file);
                const content = attachment.mime_type.startsWith('image/') && attachment.preview_url
                    ? { type: 'taskImage', attrs: { src: attachment.preview_url, alt: attachment.original_name, attachmentId: attachment.id } }
                    : { type: 'taskFile', attrs: { href: attachment.download_url, label: attachment.original_name, attachmentId: attachment.id } };
                editor?.chain().focus().insertContent(content).run();
            }
        } catch (error) {
            uploadError = error instanceof Error ? error.message : 'File gagal diunggah.';
        } finally {
            uploading = false;
            onUploadStateChange?.(false);
        }
    }

    function handlePaste(event: ClipboardEvent): boolean {
        if (!uploadFile) return false;
        const files = Array.from(event.clipboardData?.items ?? [])
            .filter((item) => item.kind === 'file')
            .map((item) => item.getAsFile())
            .filter((file): file is File => file !== null);

        if (files.length === 0) return false;
        event.preventDefault();
        const pastedText = event.clipboardData?.getData('text/plain');
        if (pastedText) editor?.chain().focus().insertContent(pastedText).run();
        void insertFiles(files);

        return true;
    }

    function addLink(): void {
        const href = window.prompt('Tempel URL tautan');
        if (!href) return;
        const safeUrl = /^(https?:|mailto:)/i.test(href) ? href : `https://${href}`;
        editor?.chain().focus().extendMarkRange('link').setLink({ href: safeUrl }).run();
    }

    function chooseMention(member: Member): void {
        editor?.chain().focus().deleteRange({ from: mentionFrom, to: mentionTo }).insertContent({
            type: 'text',
            text: `@${member.name}`,
            marks: [{ type: 'taskMention', attrs: { id: String(member.id), label: member.name } }],
        }).insertContent(' ').run();
        selectedMentionIds = [...new Set([...selectedMentionIds, String(member.id)])];
        mentionMenuOpen = false;
        element.removeAttribute('aria-activedescendant');
        element.removeAttribute('aria-autocomplete');
    }

    function updateMentionMenu(activeEditor: Editor): void {
        const selectionAnchor = activeEditor.state.selection.$from;
        const blockStart = selectionAnchor.start();
        const textBeforeCursor = activeEditor.state.doc.textBetween(Math.max(blockStart, selectionAnchor.pos - 80), selectionAnchor.pos, '\n');
        const match = textBeforeCursor.match(/(^|[\s([{])@([\p{L}\p{N}_.-]*)$/u);
        if (!match) {
            mentionMenuOpen = false;
            element.removeAttribute('aria-activedescendant');
            element.removeAttribute('aria-autocomplete');
            return;
        }

        mentionQuery = match[2];
        mentionFrom = selectionAnchor.pos - match[0].length + match[1].length;
        mentionTo = selectionAnchor.pos;
        activeMentionIndex = 0;
        mentionMenuOpen = true;
        element.setAttribute('aria-autocomplete', 'list');
        const cursor = activeEditor.view.coordsAtPos(mentionTo);
        const container = mentionContainer.getBoundingClientRect();
        mentionMenuTop = cursor.bottom - container.top + 4;
        mentionMenuLeft = Math.max(0, Math.min(cursor.left - container.left, container.width - 288));
        if (filteredMembers.length > 0) {
            element.setAttribute('aria-activedescendant', `task-mention-option-${filteredMembers[activeMentionIndex].id}`);
        } else {
            element.removeAttribute('aria-activedescendant');
        }
    }

    function handleMentionKeydown(event: KeyboardEvent): boolean {
        if (!mentionMenuOpen) return false;

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (filteredMembers.length === 0) return false;
            event.preventDefault();
            const direction = event.key === 'ArrowDown' ? 1 : -1;
            activeMentionIndex = (activeMentionIndex + direction + filteredMembers.length) % filteredMembers.length;
            element.setAttribute('aria-activedescendant', `task-mention-option-${filteredMembers[activeMentionIndex].id}`);

            return true;
        }

        if (event.key === 'Enter' && filteredMembers.length > 0) {
            event.preventDefault();
            chooseMention(filteredMembers[activeMentionIndex]);

            return true;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            mentionMenuOpen = false;
            element.removeAttribute('aria-activedescendant');
            element.removeAttribute('aria-autocomplete');

            return true;
        }

        return false;
    }

    function removeMention(id: string): void {
        editor?.chain().focus().command(({ tr, state }) => {
            state.doc.descendants((node, position) => {
                if (!node.isText) return;
                for (const mark of node.marks) {
                    if (mark.type.name === 'taskMention' && String(mark.attrs.id) === id) {
                        tr.removeMark(position, position + node.nodeSize, mark.type);
                    }
                }
            });

            return true;
        }).run();
        selectedMentionIds = selectedMentionIds.filter((selectedId) => selectedId !== id);
    }

    onMount(() => {
        editor = new Editor({
            element,
            extensions: [StarterKit.configure({ link: { openOnClick: false, autolink: true, linkOnPaste: true } }), Placeholder.configure({ placeholder: 'Tulis deskripsi Task…' }), TaskMention, TaskImage, TaskFile],
            content: initialContent(),
            editable: !readonly,
            editorProps: {
                attributes: { class: `task-rich-text ${readonly ? '' : 'task-rich-text-editable min-h-36'} px-1 py-3 text-sm leading-6 outline-none` },
                handlePaste: (_view, event) => handlePaste(event),
                handleKeyDown: (_view, event) => handleMentionKeydown(event),
                handleDOMEvents: { blur: () => { mentionMenuOpen = false; element.removeAttribute('aria-activedescendant'); element.removeAttribute('aria-autocomplete'); return false; } },
            },
            onUpdate: ({ editor: activeEditor }) => {
                serialized = JSON.stringify(activeEditor.getJSON());
                updateMentionMenu(activeEditor);
            },
            onSelectionUpdate: ({ editor: activeEditor }) => updateMentionMenu(activeEditor),
        });
        serialized = JSON.stringify(editor.getJSON());
        selectedMentionIds = mentionedUsers.map((member) => String(member.id));

        return () => editor?.destroy();
    });
</script>

{#if !readonly}
    <div class="flex flex-wrap items-center gap-1 border-b border-border/70 py-2" role="toolbar" aria-label="Format deskripsi Task">
        <Button type="button" variant="ghost" size="sm" aria-label="Tebal" title="Tebal" onclick={() => editor?.chain().focus().toggleBold().run()}><strong>B</strong></Button>
        <Button type="button" variant="ghost" size="sm" aria-label="Miring" title="Miring" onclick={() => editor?.chain().focus().toggleItalic().run()}><em>I</em></Button>
        <Button type="button" variant="ghost" size="sm" aria-label="Daftar berpoin" title="Daftar berpoin" onclick={() => editor?.chain().focus().toggleBulletList().run()}>• Daftar</Button>
        <Button type="button" variant="ghost" size="sm" aria-label="Daftar bernomor" title="Daftar bernomor" onclick={() => editor?.chain().focus().toggleOrderedList().run()}>1. Daftar</Button>
        <Button type="button" variant="ghost" size="sm" aria-label="Tambah tautan" title="Tambah tautan" onclick={addLink}>Tautan</Button>
        {#if uploadFile}<label class="inline-flex h-8 cursor-pointer items-center rounded-md px-3 text-xs font-medium hover:bg-accent" aria-busy={uploading}>
            {uploading ? 'Mengunggah…' : 'File / gambar'}
            <input type="file" accept=".csv,.doc,.docx,.jpeg,.jpg,.pdf,.png,.txt,.webp,.xls,.xlsx" multiple class="sr-only" onchange={(event) => { void insertFiles(Array.from(event.currentTarget.files ?? [])); event.currentTarget.value = ''; }} />
        </label>{/if}
    </div>
    {#if selectedMentionIds.length > 0}<div class="flex flex-wrap gap-1.5 border-b border-border/70 py-2" aria-label="Orang yang ditandai">{#each selectedMentionIds as id (id)}{@const member = [...members, ...mentionedUsers].find((person) => String(person.id) === id)}{#if member}<span class="inline-flex min-h-7 items-center gap-1 rounded-full bg-muted px-2 text-xs"><span>@{member.name}</span><Button type="button" variant="ghost" size="icon" class="size-5" aria-label={`Hapus tag ${member.name}`} onclick={() => removeMention(id)}>×</Button></span>{/if}{/each}</div>{/if}
    <input type="hidden" name="description" value={serialized} />
    <input type="hidden" name="mentioned_user_ids_present" value="1" />
    {#each selectedMentionIds as id}<input type="hidden" name="mentioned_user_ids[]" value={id} />{/each}
{/if}
<div class="relative" bind:this={mentionContainer}>
    <div bind:this={element} aria-label={readonly ? 'Deskripsi Task' : 'Editor deskripsi Task'}></div>
    {#if !readonly && mentionMenuOpen}
        <div class="absolute z-50 w-72 max-w-full overflow-hidden rounded-md border border-border bg-popover py-1 text-popover-foreground shadow-lg" style={`top: ${mentionMenuTop}px; left: ${mentionMenuLeft}px;`} role="listbox" aria-label="Anggota yang cocok">
            {#each filteredMembers as member, index (member.id)}
                <button id={`task-mention-option-${member.id}`} type="button" role="option" aria-selected={index === activeMentionIndex} class="flex min-h-11 w-full items-center gap-2 px-3 text-left hover:bg-accent aria-selected:bg-accent" onpointerdown={(event) => event.preventDefault()} onclick={() => chooseMention(member)}>
                    <UserAvatar user={member} size="size-8" label={false} />
                    <span class="min-w-0"><span class="block truncate text-sm font-medium">{member.name}</span><span class="block truncate text-xs text-muted-foreground">{member.email}</span></span>
                </button>
            {:else}
                <p class="px-3 py-2 text-xs text-muted-foreground">Tidak ada anggota yang cocok.</p>
            {/each}
        </div>
    {/if}
</div>
{#if readonly && mentionedUsers.length > 0}<p class="mt-3 text-xs text-muted-foreground"><span class="font-medium">Ditandai:</span> {mentionedUsers.map((member) => member.name).join(', ')}</p>{/if}
{#if uploadError}<p class="mt-2 text-xs text-destructive" role="alert">{uploadError}</p>{/if}

<style>
    :global(.task-rich-text p) { margin: 0.35rem 0; }
    :global(.task-rich-text ul) { list-style: disc; padding-left: 1.5rem; }
    :global(.task-rich-text ol) { list-style: decimal; padding-left: 1.5rem; }
    :global(.task-rich-text a:not([data-task-file])) { color: var(--primary); text-decoration: underline; }
    :global(.task-rich-text .task-mention) { border-radius: 0.25rem; background: color-mix(in srgb, var(--primary) 12%, transparent); color: var(--primary); padding: 0.1rem 0.25rem; }
    :global(.task-rich-text .task-rich-file) { display: inline-flex; border-radius: 0.35rem; background: var(--muted); padding: 0.1rem 0.4rem; text-decoration: underline; }
    :global(.task-rich-text .task-rich-image) { display: inline-block; max-width: min(100%, 28rem); max-height: 22rem; border-radius: 0.35rem; vertical-align: middle; object-fit: contain; }
    :global(.task-rich-text-editable p.is-editor-empty:first-child::before) { content: 'Tulis deskripsi Task…'; color: var(--muted-foreground); pointer-events: none; float: left; height: 0; }
</style>
