<script lang="ts">
    import { onMount } from 'svelte';
    import { Editor, Mark, Node, type JSONContent } from '@tiptap/core';
    import StarterKit from '@tiptap/starter-kit';
    import Placeholder from '@tiptap/extension-placeholder';
    import Attachment from 'carbon-icons-svelte/lib/Attachment.svelte';
    import Code from 'carbon-icons-svelte/lib/Code.svelte';
    import ListBulleted from 'carbon-icons-svelte/lib/ListBulleted.svelte';
    import ListNumbered from 'carbon-icons-svelte/lib/ListNumbered.svelte';
    import Quotes from 'carbon-icons-svelte/lib/Quotes.svelte';
    import TextBold from 'carbon-icons-svelte/lib/TextBold.svelte';
    import TextItalic from 'carbon-icons-svelte/lib/TextItalic.svelte';
    import TextUnderline from 'carbon-icons-svelte/lib/TextUnderline.svelte';
    import TrashCan from 'carbon-icons-svelte/lib/TrashCan.svelte';
    import { Button } from '@/components/ui/button';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import PersonChip from '@/components/PersonChip.svelte';
    import { avatarColor } from '@/lib/avatar-color';
    import { getInitials } from '@/lib/initials';

    type Member = { id: number; name: string; email: string; avatar?: string | null };
    type Attachment = { id: string; original_name: string; mime_type: string; size: number; download_url: string; preview_url: string | null };

    function safeAttachmentPath(value: string, preview: boolean): string {
        try {
            const url = new URL(value, window.location.origin);
            if (url.origin !== window.location.origin) return '';

            const pattern = preview
                ? /^\/workspaces\/[^/]+\/projects\/[^/]+\/tasks\/[^/]+\/attachments\/[^/]+\/preview$/
                : /^\/workspaces\/[^/]+\/projects\/[^/]+\/tasks\/[^/]+\/attachments\/[^/]+$/;

            return pattern.test(url.pathname) ? url.pathname : '';
        } catch {
            return '';
        }
    }

    let { value = '', fieldName = 'description', contentLabel = 'deskripsi Task', placeholder = 'Tulis deskripsi Task…', autosave = true, queueUploads = false, mentionedUsers = [], members = [], readonly = false, saving = false, uploadFile }: {
        value?: string;
        fieldName?: string;
        contentLabel?: string;
        placeholder?: string;
        autosave?: boolean;
        queueUploads?: boolean;
        mentionedUsers?: Member[];
        members?: Member[];
        readonly?: boolean;
        saving?: boolean;
        uploadFile?: (file: File) => Promise<Attachment>;
    } = $props();

    let element = $state<HTMLDivElement>();
    let pendingFileInput = $state<HTMLInputElement>();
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
    let pendingFiles: File[] = [];
    let uploadError = $state('');
    let selectionVersion = $state(0);
    let blockStyle = $state('paragraph');
    let saveState = $state<'pending' | 'saving' | 'saved'>('saved');
    let saveTimer: ReturnType<typeof setTimeout> | undefined;
    let needsSaveAfterPendingWork = false;

    function scheduleSave(): void {
        if (readonly || !autosave) return;
        saveState = 'pending';
        if (saveTimer) clearTimeout(saveTimer);
        saveTimer = setTimeout(() => {
            saveTimer = undefined;
            if (uploading || saving) {
                needsSaveAfterPendingWork = true;
                return;
            }

            element?.closest('form')?.requestSubmit();
        }, 700);
    }

    $effect(() => {
        if (saving) {
            saveState = 'saving';
        } else if (saveState === 'saving') {
            saveState = 'saved';
            if (needsSaveAfterPendingWork) {
                needsSaveAfterPendingWork = false;
                scheduleSave();
            }
        }
    });

    function isActive(name: string): boolean {
        selectionVersion;

        return editor?.isActive(name) ?? false;
    }

    function setBlock(value: string): void {
        blockStyle = value;
        if (value === 'paragraph') {
            editor?.chain().focus().setParagraph().run();
        } else {
            editor?.chain().focus().setHeading({ level: Number(value) as 1 | 2 | 3 }).run();
        }
    }

    function syncBlockStyle(activeEditor: Editor): void {
        blockStyle = activeEditor.isActive('heading', { level: 1 })
            ? '1'
            : activeEditor.isActive('heading', { level: 2 })
              ? '2'
              : activeEditor.isActive('heading', { level: 3 })
                ? '3'
                : 'paragraph';
    }

    function insertCodeBlockBelow(): void {
        if (!editor) return;

        const selectionStart = editor.state.selection.$from;
        const position = selectionStart.depth > 0 ? selectionStart.after(selectionStart.depth) : selectionStart.pos;

        editor.chain().focus().insertContentAt(position, { type: 'codeBlock' }).setTextSelection(position + 1).run();
    }

    function clearContent(): void {
        if (editor?.isEmpty || !window.confirm(`Kosongkan ${contentLabel}?`)) return;
        selectedMentionIds = [];
        pendingFiles = [];
        if (pendingFileInput) pendingFileInput.files = new DataTransfer().files;
        editor?.commands.clearContent();
    }

    const TaskMention = Mark.create({
        name: 'taskMention',
        inclusive: false,
        addAttributes() {
            return { id: { default: null }, label: { default: null }, avatar: { default: null } };
        },
        parseHTML() {
            return [{ tag: 'span[data-task-mention]', getAttrs: (element) => ({ id: (element as HTMLElement).dataset.userId, label: (element as HTMLElement).dataset.userName, avatar: (element as HTMLElement).dataset.userAvatar }) }];
        },
        renderHTML({ HTMLAttributes }) {
            const label = String(HTMLAttributes.label ?? 'Pengguna');
            const avatar = typeof HTMLAttributes.avatar === 'string' ? HTMLAttributes.avatar : '';
            const avatarContent = avatar
                ? ['img', { src: avatar, alt: '', class: 'task-mention-avatar-image' }]
                : getInitials(label);

            return ['span', { 'data-task-mention': '', 'data-user-id': HTMLAttributes.id, 'data-user-name': label, 'data-user-avatar': avatar, class: 'task-mention' }, ['span', { class: `task-mention-avatar ${avatar ? 'bg-muted' : avatarColor(label)}` }, avatarContent], ['span', { class: 'task-mention-label' }, 0]];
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
            const safeSrc = safeAttachmentPath(String(HTMLAttributes.src ?? ''), true);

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
            const safeHref = safeAttachmentPath(String(HTMLAttributes.href ?? ''), false);
            const label = String(HTMLAttributes.label ?? 'Unduh file');

            return [
                'a',
                { href: safeHref, 'data-task-file': '', class: 'task-rich-file', target: '_blank', rel: 'noopener noreferrer', title: label },
                ['http://www.w3.org/2000/svg svg', { viewBox: '0 0 32 32', class: 'task-rich-file-icon', 'aria-hidden': 'true' }, ['path', { d: 'M28.1,18.9L13.1,3.9c-2.5-2.6-6.6-2.6-9.2-0.1S1.3,10.5,3.9,13c0,0,0.1,0.1,0.1,0.1L6.8,16l1.4-1.4-2.9-2.9C3.6,10,3.6,7.1,5.3,5.4s4.6-1.8,6.3-0.1c0,0,0,0,0.1,0.1l14.9,14.9c1.8,1.7,1.8,4.6,0.1,6.3-1.7,1.8-4.6,1.8-6.3,0.1c0,0,0,0-0.1-0.1l-7.4-7.4c-1-1-0.9-2.6,0-3.5c1-0.9,2.5-0.9,3.5,0l4.1,4.1 1.4-1.4-4.2-4.2c-1.8-1.7-4.6-1.6-6.3,0.2-1.6,1.7-1.6,4.4,0,6.2l7.5,7.5c2.5,2.6,6.6,2.6,9.2,0.1S30.7,21.5,28.1,18.9z' }]],
                ['span', { class: 'task-rich-file-label' }, label],
            ];
        },
    });

    const TaskPendingFile = Node.create({
        name: 'taskPendingFile',
        inline: true,
        group: 'inline',
        atom: true,
        addAttributes() {
            return { index: { default: null }, name: { default: 'Lampiran' }, mimeType: { default: '' }, previewUrl: { default: null } };
        },
        renderHTML({ HTMLAttributes }) {
            const name = String(HTMLAttributes.name ?? 'Lampiran');
            const previewUrl = typeof HTMLAttributes.previewUrl === 'string' && HTMLAttributes.previewUrl.startsWith('blob:') ? HTMLAttributes.previewUrl : '';

            if (String(HTMLAttributes.mimeType ?? '').startsWith('image/')) {
                return ['img', { src: previewUrl, alt: name, 'data-task-pending-file': String(HTMLAttributes.index ?? ''), class: 'task-rich-image' }];
            }

            return ['span', { 'data-task-pending-file': String(HTMLAttributes.index ?? ''), class: 'task-rich-file', title: name }, ['span', { class: 'task-rich-file-label' }, name]];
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

        function hydrateMention(node: JSONContent): JSONContent {
            const marks = node.marks?.map((mark) => {
                if (mark.type !== 'taskMention') return mark;
                const member = [...members, ...mentionedUsers].find((person) => String(person.id) === String(mark.attrs?.id));

                return { ...mark, attrs: { ...mark.attrs, label: member?.name ?? mark.attrs?.label, avatar: member?.avatar ?? mark.attrs?.avatar } };
            });
            const isMention = node.marks?.some((mark) => mark.type === 'taskMention');

            return {
                ...node,
                ...(marks ? { marks } : {}),
                ...(node.content ? { content: node.content.map(hydrateMention) } : {}),
                ...(isMention && node.text ? { text: node.text.replace(/^@/u, '') } : {}),
            };
        }

        return hydrateMention(content);
    }

    function syncMentionIds(activeEditor: Editor): void {
        const ids = new Set<string>();
        activeEditor.state.doc.descendants((node) => {
            for (const mark of node.marks) {
                if (mark.type.name === 'taskMention' && mark.attrs.id !== null) ids.add(String(mark.attrs.id));
            }
        });
        selectedMentionIds = [...ids];
    }

    function attachMentionMenu(node: HTMLElement): () => void {
        document.body.append(node);

        return () => node.remove();
    }

    function queueFiles(files: File[], insertionPosition = editor?.state.selection.from): void {
        if (!editor || files.length === 0) return;
        const startIndex = pendingFiles.length;
        pendingFiles = [...pendingFiles, ...files];
        const transfer = new DataTransfer();
        pendingFiles.forEach((file) => transfer.items.add(file));
        if (pendingFileInput) pendingFileInput.files = transfer.files;
        let position = insertionPosition ?? editor.state.selection.from;

        files.forEach((file, index) => {
            editor?.chain().insertContentAt(position, {
                type: 'taskPendingFile',
                attrs: { index: startIndex + index, name: file.name, mimeType: file.type, previewUrl: file.type.startsWith('image/') ? URL.createObjectURL(file) : null },
            }).run();
            position += 1;
        });
        editor.chain().focus().run();
    }

    async function insertFiles(files: File[], insertionPosition = editor?.state.selection.from): Promise<void> {
        if (files.length === 0) return;
        if (!uploadFile) {
            if (queueUploads) queueFiles(files, insertionPosition);
            return;
        }
        uploading = true;
        uploadError = '';

        try {
            for (const file of files) {
                const attachment = await uploadFile(file);
                const content = attachment.mime_type.startsWith('image/') && attachment.preview_url
                    ? { type: 'taskImage', attrs: { src: attachment.preview_url, alt: attachment.original_name, attachmentId: attachment.id } }
                    : { type: 'taskFile', attrs: { href: attachment.download_url, label: attachment.original_name, attachmentId: attachment.id } };
                const position = insertionPosition ?? editor?.state.selection.from;
                if (editor && position !== undefined) {
                    editor.chain().insertContentAt(position, content).setTextSelection(position + 1).focus().run();
                    insertionPosition = position + 1;
                }
            }
        } catch (error) {
            uploadError = error instanceof Error ? error.message : 'File gagal diunggah.';
        } finally {
            uploading = false;
            if (needsSaveAfterPendingWork && !saving) {
                needsSaveAfterPendingWork = false;
                scheduleSave();
            }
        }
    }

    function handlePaste(event: ClipboardEvent): boolean {
        if (!uploadFile && !queueUploads) return false;
        const files = Array.from(event.clipboardData?.items ?? [])
            .filter((item) => item.kind === 'file')
            .map((item) => item.getAsFile())
            .filter((file): file is File => file !== null);

        if (files.length === 0) return false;
        const insertionPosition = editor?.state.selection.from;
        event.preventDefault();
        const pastedText = event.clipboardData?.getData('text/plain');
        if (pastedText) editor?.chain().focus().insertContent(pastedText).run();
        void insertFiles(files, insertionPosition === undefined ? undefined : insertionPosition + (pastedText?.length ?? 0));

        return true;
    }

    function addLink(): void {
        const activeEditor = editor;
        if (!activeEditor) return;

        const { empty } = activeEditor.state.selection;
        const href = window.prompt('Tempel URL tautan');
        if (!href) return;
        const safeUrl = /^(https?:|mailto:)/i.test(href) ? href : `https://${href}`;

        if (empty) {
            activeEditor.chain().focus().insertContent({
                type: 'text',
                text: safeUrl,
                marks: [{ type: 'link', attrs: { href: safeUrl } }],
            }).run();

            return;
        }

        activeEditor.chain().focus().extendMarkRange('link').setLink({ href: safeUrl }).run();
    }

    function insertMentionTrigger(): void {
        const activeEditor = editor;
        if (!activeEditor) return;

        const position = activeEditor.state.selection.from;
        const previousCharacter = position > 0 ? activeEditor.state.doc.textBetween(position - 1, position, '\n', '\0') : '';
        const prefix = previousCharacter && !/[\s([{]/u.test(previousCharacter) ? ' ' : '';

        activeEditor.chain().focus().insertContent(`${prefix}@`).run();
    }

    function chooseMention(member: Member): void {
        editor?.chain().focus().deleteRange({ from: mentionFrom, to: mentionTo }).insertContent({
            type: 'text',
            text: member.name,
            marks: [{ type: 'taskMention', attrs: { id: String(member.id), label: member.name, avatar: member.avatar ?? null } }],
        }).unsetMark('taskMention').insertContent(' ').run();
        mentionMenuOpen = false;
        element?.removeAttribute('aria-activedescendant');
        element?.removeAttribute('aria-autocomplete');
    }

    function updateMentionMenu(activeEditor: Editor): void {
        if (!element) return;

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
        const menuHeight = Math.min(Math.max(filteredMembers.length, 1) * 44 + 8, 264);
        mentionMenuTop = cursor.bottom + menuHeight + 8 <= window.innerHeight
            ? cursor.bottom + 4
            : Math.max(8, cursor.top - menuHeight - 4);
        mentionMenuLeft = Math.max(8, Math.min(cursor.left, window.innerWidth - 296));
        if (filteredMembers.length > 0) {
            element?.setAttribute('aria-activedescendant', `task-mention-option-${filteredMembers[activeMentionIndex].id}`);
        } else {
            element?.removeAttribute('aria-activedescendant');
        }
    }

    function handleMentionKeydown(event: KeyboardEvent): boolean {
        if (!mentionMenuOpen && editor && editor.state.selection.empty && (event.key === 'Backspace' || event.key === 'Delete')) {
            const backwards = event.key === 'Backspace';
            const position = editor.state.selection.from;
            const adjacentNode = backwards ? editor.state.selection.$from.nodeBefore : editor.state.selection.$from.nodeAfter;
            const isMention = (node: typeof adjacentNode): boolean => Boolean(node?.isText && node.marks.some((mark) => mark.type.name === 'taskMention'));
            let from: number | undefined;
            let to: number | undefined;

            if (isMention(adjacentNode)) {
                from = backwards ? position - adjacentNode!.nodeSize : position;
                to = backwards ? position : position + adjacentNode!.nodeSize;
            } else if (adjacentNode?.isText && adjacentNode.text === ' ') {
                const mentionPosition = backwards ? position - adjacentNode.nodeSize : position + adjacentNode.nodeSize;
                const mentionNode = backwards
                    ? editor.state.doc.resolve(mentionPosition).nodeBefore
                    : editor.state.doc.resolve(mentionPosition).nodeAfter;
                if (isMention(mentionNode)) {
                    from = backwards ? mentionPosition - mentionNode!.nodeSize : position;
                    to = backwards ? position : mentionPosition + mentionNode!.nodeSize;
                }
            }

            if (from !== undefined && to !== undefined) {
                event.preventDefault();
                editor.chain().focus().deleteRange({ from, to }).run();

                return true;
            }
        }

        if (!mentionMenuOpen) return false;

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (filteredMembers.length === 0) return false;
            event.preventDefault();
            const direction = event.key === 'ArrowDown' ? 1 : -1;
            activeMentionIndex = (activeMentionIndex + direction + filteredMembers.length) % filteredMembers.length;
            element?.setAttribute('aria-activedescendant', `task-mention-option-${filteredMembers[activeMentionIndex].id}`);
            requestAnimationFrame(() => document.getElementById(`task-mention-option-${filteredMembers[activeMentionIndex].id}`)?.scrollIntoView({ block: 'nearest' }));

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
            element?.removeAttribute('aria-activedescendant');
            element?.removeAttribute('aria-autocomplete');

            return true;
        }

        return false;
    }

    onMount(() => {
        editor = new Editor({
            element: element!,
            extensions: [StarterKit.configure({ link: { openOnClick: readonly, autolink: true, linkOnPaste: true } }), Placeholder.configure({ placeholder }), TaskMention, TaskImage, TaskFile, TaskPendingFile],
            content: initialContent(),
            editable: !readonly,
            editorProps: {
                attributes: { class: `task-rich-text ${readonly ? '' : 'task-rich-text-editable min-h-36'} px-1 py-3 text-sm leading-6 outline-none` },
                handlePaste: (_view, event) => handlePaste(event),
                handleKeyDown: (_view, event) => handleMentionKeydown(event),
                handleDOMEvents: { blur: () => { mentionMenuOpen = false; element?.removeAttribute('aria-activedescendant'); element?.removeAttribute('aria-autocomplete'); return false; } },
            },
            onUpdate: ({ editor: activeEditor }) => {
                serialized = JSON.stringify(activeEditor.getJSON());
                syncMentionIds(activeEditor);
                updateMentionMenu(activeEditor);
                scheduleSave();
            },
            onSelectionUpdate: ({ editor: activeEditor }) => {
                selectionVersion++;
                syncBlockStyle(activeEditor);
                updateMentionMenu(activeEditor);
            },
        });
        serialized = JSON.stringify(editor.getJSON());
        syncMentionIds(editor);

        return () => editor?.destroy();
    });
</script>

{#if !readonly}
    <div class="overflow-hidden rounded-lg border border-border/80 bg-background focus-within:border-ring/70 focus-within:ring-2 focus-within:ring-ring/15">
        <div class="flex min-w-0 items-center gap-0.5 overflow-x-auto border-b border-border/70 px-1.5 py-1" role="toolbar" aria-label={`Format ${contentLabel}`}>
            {#if uploadFile || queueUploads}<label class="inline-flex size-7 shrink-0 cursor-pointer items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-foreground focus-within:ring-2 focus-within:ring-ring" aria-label="Lampirkan file" title={uploading ? 'Mengunggah file…' : 'Lampirkan file'} aria-busy={uploading}><Attachment class="size-4" aria-hidden="true" /><input type="file" accept=".csv,.doc,.docx,.jpeg,.jpg,.pdf,.png,.txt,.webp,.xls,.xlsx" multiple class="sr-only" disabled={uploading} name={queueUploads ? 'attachments[]' : undefined} bind:this={pendingFileInput} onchange={(event) => { void insertFiles(Array.from(event.currentTarget.files ?? [])); if (!queueUploads) event.currentTarget.value = ''; }} /></label>{/if}
            <Button type="button" variant="ghost" size="icon" class="size-7 shrink-0 text-muted-foreground" aria-label="Tandai anggota dengan mention" title="Tandai anggota" onpointerdown={(event) => event.preventDefault()} onclick={insertMentionTrigger}><span class="text-sm font-semibold" aria-hidden="true">@</span></Button>
            <Select value={blockStyle} onValueChange={setBlock}>
                <SelectTrigger id="task-description-block-style" aria-label="Gaya teks" class="h-7 w-32 shrink-0 justify-between border-transparent bg-transparent px-1.5 text-xs shadow-none hover:bg-muted/50 focus:ring-2">
                    <span class={blockStyle === '1' ? 'text-sm font-semibold' : blockStyle === '2' ? 'text-xs font-semibold' : blockStyle === '3' ? 'text-xs font-medium' : 'text-xs'}>{blockStyle === '1' ? 'Heading 1' : blockStyle === '2' ? 'Heading 2' : blockStyle === '3' ? 'Heading 3' : 'Paragraf'}</span>
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="paragraph"><span class="text-sm">Paragraf</span></SelectItem>
                    <SelectItem value="1"><span class="text-lg font-semibold">Heading 1</span></SelectItem>
                    <SelectItem value="2"><span class="text-base font-semibold">Heading 2</span></SelectItem>
                    <SelectItem value="3"><span class="text-sm font-semibold">Heading 3</span></SelectItem>
                </SelectContent>
            </Select>
            <span class="mx-0.5 h-5 w-px shrink-0 bg-border/70" aria-hidden="true"></span>
            <Button type="button" variant="ghost" size="icon" class={`size-7 shrink-0 ${isActive('bold') ? 'bg-accent text-accent-foreground' : ''}`} aria-label="Tebal" title="Tebal" aria-pressed={isActive('bold')} onclick={() => editor?.chain().focus().toggleBold().run()}><TextBold class="size-4" aria-hidden="true" /></Button>
            <Button type="button" variant="ghost" size="icon" class={`size-7 shrink-0 ${isActive('italic') ? 'bg-accent text-accent-foreground' : ''}`} aria-label="Miring" title="Miring" aria-pressed={isActive('italic')} onclick={() => editor?.chain().focus().toggleItalic().run()}><TextItalic class="size-4" aria-hidden="true" /></Button>
            <Button type="button" variant="ghost" size="icon" class={`size-7 shrink-0 ${isActive('underline') ? 'bg-accent text-accent-foreground' : ''}`} aria-label="Garis bawah" title="Garis bawah" aria-pressed={isActive('underline')} onclick={() => editor?.chain().focus().toggleUnderline().run()}><TextUnderline class="size-4" aria-hidden="true" /></Button>
            <span class="mx-0.5 h-5 w-px shrink-0 bg-border/70" aria-hidden="true"></span>
            <Button type="button" variant="ghost" size="icon" class={`size-7 shrink-0 ${isActive('bulletList') ? 'bg-accent text-accent-foreground' : ''}`} aria-label="Daftar berpoin" title="Daftar berpoin" aria-pressed={isActive('bulletList')} onclick={() => editor?.chain().focus().toggleBulletList().run()}><ListBulleted class="size-4" aria-hidden="true" /></Button>
            <Button type="button" variant="ghost" size="icon" class={`size-7 shrink-0 ${isActive('orderedList') ? 'bg-accent text-accent-foreground' : ''}`} aria-label="Daftar bernomor" title="Daftar bernomor" aria-pressed={isActive('orderedList')} onclick={() => editor?.chain().focus().toggleOrderedList().run()}><ListNumbered class="size-4" aria-hidden="true" /></Button>
            <Button type="button" variant="ghost" size="icon" class={`size-7 shrink-0 ${isActive('blockquote') ? 'bg-accent text-accent-foreground' : ''}`} aria-label="Kutipan" title="Kutipan" aria-pressed={isActive('blockquote')} onclick={() => editor?.chain().focus().toggleBlockquote().run()}><Quotes class="size-4" aria-hidden="true" /></Button>
            <Button type="button" variant="ghost" size="icon" class="size-7 shrink-0" aria-label="Sisipkan blok kode di bawah" title="Sisipkan blok kode di bawah" onclick={insertCodeBlockBelow}><Code class="size-4" aria-hidden="true" /></Button>
            <span class="mx-0.5 h-5 w-px shrink-0 bg-border/70" aria-hidden="true"></span>
            <Button type="button" variant="ghost" size="icon" class="size-7 shrink-0" aria-label="Tambah tautan" title="Tambah tautan" onclick={addLink}><span class="text-xs font-semibold underline" aria-hidden="true">URL</span></Button>
            <span class="flex-1"></span>
            <Button type="button" variant="ghost" size="icon" class="size-7 shrink-0 text-muted-foreground hover:text-destructive" aria-label="Kosongkan deskripsi" title="Kosongkan deskripsi" onclick={clearContent}><TrashCan class="size-4" aria-hidden="true" /></Button>
        </div>
        {#if autosave}<input type="hidden" name="_autosave" value="1" />{/if}
        <input type="hidden" name={fieldName} value={serialized} />
        {#if autosave}<input type="hidden" name="mentioned_user_ids_present" value="1" />{/if}
        {#each selectedMentionIds as id}<input type="hidden" name="mentioned_user_ids[]" value={id} />{/each}
        <div class="relative px-3">
            <div bind:this={element} aria-label={`Editor ${contentLabel}`}></div>
            {#if mentionMenuOpen}
                <div {@attach attachMentionMenu} class="fixed z-50 max-h-64 w-72 max-w-[calc(100vw-1rem)] overflow-x-hidden overflow-y-auto overscroll-contain rounded-md border border-border bg-popover p-1.5 text-popover-foreground shadow-lg" style={`top: ${mentionMenuTop}px; left: ${mentionMenuLeft}px;`} role="listbox" aria-label="Anggota yang cocok">
                    {#each filteredMembers as member, index (member.id)}
                        <button id={`task-mention-option-${member.id}`} type="button" role="option" aria-selected={index === activeMentionIndex} class="flex min-h-10 w-full items-center rounded-md px-1.5 text-left hover:bg-accent aria-selected:bg-accent" onpointerdown={(event) => event.preventDefault()} onclick={() => chooseMention(member)}>
                            <PersonChip user={member} size="size-5" class="text-sm" />
                        </button>
                    {:else}<p class="px-3 py-2 text-xs text-muted-foreground">Tidak ada anggota yang cocok.</p>{/each}
                </div>
            {/if}
        </div>
    </div>
{/if}
{#if readonly}<div class="relative">
    <div bind:this={element} aria-label={contentLabel}></div>
    {#if !readonly && mentionMenuOpen}
        <div {@attach attachMentionMenu} class="fixed z-50 max-h-64 w-72 max-w-[calc(100vw-1rem)] overflow-x-hidden overflow-y-auto overscroll-contain rounded-md border border-border bg-popover p-1.5 text-popover-foreground shadow-lg" style={`top: ${mentionMenuTop}px; left: ${mentionMenuLeft}px;`} role="listbox" aria-label="Anggota yang cocok">
            {#each filteredMembers as member, index (member.id)}
                <button id={`task-mention-option-${member.id}`} type="button" role="option" aria-selected={index === activeMentionIndex} class="flex min-h-10 w-full items-center rounded-md px-1.5 text-left hover:bg-accent aria-selected:bg-accent" onpointerdown={(event) => event.preventDefault()} onclick={() => chooseMention(member)}>
                    <PersonChip user={member} size="size-5" class="text-sm" />
                </button>
            {:else}
                <p class="px-3 py-2 text-xs text-muted-foreground">Tidak ada anggota yang cocok.</p>
            {/each}
        </div>
    {/if}
 </div>{/if}
{#if uploadError}<p class="mt-2 text-xs text-destructive" role="alert">{uploadError}</p>{/if}

<style>
    :global(.task-rich-text p) { margin: 0.35rem 0; }
    :global(.task-rich-text h1) { margin: 0.75rem 0 0.35rem; font-size: 1.25rem; font-weight: 650; line-height: 1.35; }
    :global(.task-rich-text h2) { margin: 0.7rem 0 0.3rem; font-size: 1.1rem; font-weight: 600; line-height: 1.4; }
    :global(.task-rich-text h3) { margin: 0.65rem 0 0.25rem; font-size: 1rem; font-weight: 600; line-height: 1.45; }
    :global(.task-rich-text blockquote) { margin: 0.65rem 0; border-left: 3px solid var(--primary); border-radius: 0 0.35rem 0.35rem 0; background: var(--muted); padding: 0.5rem 0.75rem; color: var(--muted-foreground); }
    :global(.task-rich-text pre) { overflow-x: auto; margin: 0.75rem 0; border: 1px solid var(--border); border-radius: 0.5rem; background: var(--muted); padding: 0.75rem 0.9rem; color: var(--foreground); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.8125rem; line-height: 1.6; }
    :global(.task-rich-text pre code) { display: block; min-height: 1.6em; white-space: pre; }
    :global(.task-rich-text ul) { list-style: disc; padding-left: 1.5rem; }
    :global(.task-rich-text ol) { list-style: decimal; padding-left: 1.5rem; }
    :global(.task-rich-text a:not([data-task-file])) { color: var(--primary); text-decoration: underline; }
    :global(.task-rich-text .task-mention) { display: inline-flex; align-items: center; gap: 0.35rem; border: 1px solid var(--border); border-radius: 9999px; background: var(--background); padding: 0.1rem 0.5rem 0.1rem 0.2rem; color: var(--foreground); vertical-align: middle; white-space: nowrap; }
    :global(.task-rich-text .task-mention-avatar) { display: inline-flex; width: 1.25rem; height: 1.25rem; flex: 0 0 auto; align-items: center; justify-content: center; overflow: hidden; border-radius: 9999px; font-size: 0.55rem; font-weight: 600; }
    :global(.task-rich-text .task-mention-avatar-image) { width: 100%; height: 100%; object-fit: cover; }
    :global(.task-rich-text .task-mention-label) { line-height: 1.25rem; }
    :global(.task-rich-text .task-rich-file) { display: inline-flex; max-width: min(100%, 24rem); min-height: 1.75rem; align-items: center; gap: 0.4rem; overflow: hidden; border: 1px solid var(--border); border-radius: 0.5rem; background: var(--muted); padding: 0.2rem 0.55rem; color: var(--foreground); text-decoration: none; vertical-align: middle; white-space: nowrap; }
    :global(.task-rich-text .task-rich-file:hover) { background: var(--accent); }
    :global(.task-rich-text .task-rich-file-icon) { width: 1rem; height: 1rem; flex: 0 0 auto; fill: currentColor; color: var(--muted-foreground); }
    :global(.task-rich-text .task-rich-file-label) { min-width: 0; overflow: hidden; text-overflow: ellipsis; }
    :global(.task-rich-text .task-rich-image) { display: inline-block; max-width: min(100%, 28rem); max-height: 22rem; border-radius: 0.35rem; vertical-align: middle; object-fit: contain; }
    :global(.task-rich-text-editable p.is-editor-empty:first-child::before) { content: attr(data-placeholder); color: var(--muted-foreground); pointer-events: none; float: left; height: 0; }
</style>
