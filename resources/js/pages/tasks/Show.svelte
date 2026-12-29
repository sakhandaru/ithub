<script module lang="ts">
    import { show } from '@/routes/workspaces/projects/tasks';

    export const layout = {
        breadcrumbs: [{ title: 'Detail Task', href: show(['', '', '']) }],
    };
</script>

<script lang="ts">
    import { Form, Link, page } from '@inertiajs/svelte';
    import Calendar from 'carbon-icons-svelte/lib/Calendar.svelte';
    import ChevronDown from 'carbon-icons-svelte/lib/ChevronDown.svelte';
    import CircleAlert from 'carbon-icons-svelte/lib/WarningAlt.svelte';
    import Chat from 'carbon-icons-svelte/lib/Chat.svelte';
    import CircleDashed from 'carbon-icons-svelte/lib/CircleDash.svelte';
    import Flag from 'carbon-icons-svelte/lib/Flag.svelte';
    import Grid from 'carbon-icons-svelte/lib/Grid.svelte';
    import LinkIcon from 'carbon-icons-svelte/lib/Link.svelte';
    import Plus from 'carbon-icons-svelte/lib/Add.svelte';
    import TrashCan from 'carbon-icons-svelte/lib/TrashCan.svelte';
    import TextAlignLeft from 'carbon-icons-svelte/lib/TextAlignLeft.svelte';
    import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
    import TaskController from '@/actions/App/Http/Controllers/TaskController';
    import CommentController from '@/actions/App/Http/Controllers/CommentController';
    import AttachmentController from '@/actions/App/Http/Controllers/AttachmentController';
    import TaskRelationController from '@/actions/App/Http/Controllers/TaskRelationController';
    import TaskBlockerController from '@/actions/App/Http/Controllers/TaskBlockerController';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import PersonChip from '@/components/PersonChip.svelte';
    import TaskRichText from '@/components/TaskRichText.svelte';
    import TaskAttachmentPreview from '@/components/TaskAttachmentPreview.svelte';
    import UserAvatar from '@/components/UserAvatar.svelte';
    import { Badge } from '@/components/ui/badge';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { formatDate, formatDateTime } from '@/lib/format-date';
    import { globalHeaderLabels, taskBreadcrumbs } from '@/lib/page-header';
    import { toUrl } from '@/lib/utils';

    type Person = { id: number; name: string; email: string; avatar?: string | null };
    type Option = { value: string; label: string };
    type Task = { id: string; identifier: string; title: string; description: string | null; expected_outcome: string | null; status: string; status_label: string; priority: string | null; priority_label: string | null; assignee: Person | null; requester: Person | null; creator: Person | null; start_date: string | null; due_date: string | null; completed_at: string | null; completion_note: string | null; evidence_url: string | null; blocked_reason: string | null; canceled_reason: string | null; reopen_reason: string | null; created_at: string | null; updated_at: string | null; milestone: { id: string; name: string; target_date: string | null } | null; module: { id: string; name: string; description: string | null } | null; release: { id: string; name: string; status: string; target_date: string | null } | null };
    type CommentItem = { id: string; body: string; created_at: string | null; user: Person | null; can_delete: boolean };
    type AttachmentItem = { id: string; original_name: string; mime_type: string; size: number; created_at: string | null; uploader: Person | null };
    type ActivityItem = { id: string; action: string; description: string | null; created_at: string | null; actor: Person | null };
    type Relation = { id: string; type: string; type_label: string; related_task: Task };
    type RelatedTask = { id: string; identifier: string; title: string; status: string; status_label: string };
    type Milestone = { id: string; name: string; target_date: string | null };
    type Module = { id: string; name: string; description: string | null };
    type Release = { id: string; name: string; status: string; target_date: string | null };
    type Blocker = { id: string; type: string; description: string; help_needed: string | null; waiting_on: string | null; target_date: string | null; status: string; opened_at: string | null; resolved_at: string | null; resolution_note: string | null; owner: Person | null };

    let { workspace, project, task, members, taggableMembers, mentionedUsers, priorities, comments, attachments, activities, milestones, modules, releases, relations, relatedTasks, blockers = [], canUpdate, canAssign, canComment, canAttach, canManageStructure, embedded = false }: {
        workspace: { id: string; name: string }; project: { id: string; name: string; identifier: string; archived_at: string | null }; task: Task; members: Person[]; taggableMembers: Person[]; mentionedUsers: Person[]; statuses: Option[]; transitionStatuses: Option[]; priorities: Option[]; comments: CommentItem[]; attachments: AttachmentItem[]; activities: ActivityItem[]; milestones: Milestone[]; modules: Module[]; releases: Release[]; relations: Relation[]; relatedTasks: RelatedTask[]; canUpdate: boolean; canTransition: boolean; canAssign: boolean; canComment: boolean; canAttach: boolean; canManageStructure: boolean; embedded?: boolean;
        blockers?: Blocker[];
    } = $props();
    let editing = $state(false);
    let commentEditorKey = $state(0);
    let relationType = $state('related');
    let relationSearch = $state('');
    let relationTaskId = $state('');
    let relationPickerOpen = $state(false);
    let blockerOwnerId = $state('none');
    const blockerOwner = $derived(taggableMembers.find((member) => String(member.id) === blockerOwnerId));
    const workspaceTimezone = $derived(page.props.workspaceContext?.active?.timezone);
    const filteredRelatedTasks = $derived(relatedTasks.filter((relatedTask) => `${relatedTask.identifier} ${relatedTask.title}`.toLowerCase().includes(relationSearch.trim().toLowerCase())).slice(0, 8));
    const richTextAttachments = $derived(attachments.map((attachment) => ({
        ...attachment,
        download_url: toUrl(AttachmentController.download({ workspace: workspace.id, project: project.id, task: task.id, attachment: attachment.id })),
        preview_url: attachment.mime_type.startsWith('image/') || attachment.mime_type === 'application/pdf' ? toUrl(AttachmentController.preview({ workspace: workspace.id, project: project.id, task: task.id, attachment: attachment.id })) : null,
    })));

    function statusColor(status: string): string {
        return { backlog: 'text-slate-600 dark:text-slate-300', in_progress: 'text-amber-600 dark:text-amber-300', review: 'text-violet-600 dark:text-violet-300', done: 'text-emerald-600 dark:text-emerald-300', blocked: 'text-rose-600 dark:text-rose-300', canceled: 'text-slate-600 dark:text-slate-300' }[status] ?? 'text-muted-foreground';
    }

    function priorityColor(priority: string): string {
        return { urgent: 'text-rose-600 dark:text-rose-300', high: 'text-orange-600 dark:text-orange-300', medium: 'text-amber-600 dark:text-amber-300', low: 'text-sky-600 dark:text-sky-300' }[priority] ?? 'text-muted-foreground';
    }

    async function uploadTaskFile(file: File): Promise<{ id: string; original_name: string; mime_type: string; size: number; download_url: string; preview_url: string | null }> {
        const formData = new FormData();
        formData.append('file', file);
        const xsrfToken = decodeURIComponent(document.cookie.split('; ').find((cookie) => cookie.startsWith('XSRF-TOKEN='))?.slice('XSRF-TOKEN='.length) ?? '');
        const response = await fetch(toUrl(AttachmentController.store({ workspace: workspace.id, project: project.id, task: task.id })), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrfToken },
            body: formData,
        });
        const result = await response.json() as { message?: string; attachment?: { id: string; original_name: string; mime_type: string; size: number; download_url: string; preview_url: string | null } };
        if (!response.ok || !result.attachment) {
            throw new Error(result.message ?? 'File gagal diunggah.');
        }

        return result.attachment;
    }
</script>

{#if !embedded}<AppHead title={`${task.identifier} · ${task.title}`} />{/if}

<div class={embedded ? 'min-w-0 bg-background' : 'mx-auto min-h-screen w-full max-w-4xl bg-background'}>
    {#if !embedded}<PageHeader breadcrumbs={taskBreadcrumbs(page.props.unitContext?.active?.name ?? workspace.name, page.props.unitContext?.active?.id, toUrl(ProjectController.index(workspace.id)), project.name, toUrl(ProjectController.show({ workspace: workspace.id, project: project.id })), toUrl(TaskController.index({ workspace: workspace.id, project: project.id })), undefined, globalHeaderLabels.task, page.props.projectContext?.active?.icon)} showSidebarTrigger />{/if}

    <header class="border-b border-border/70 px-5 py-4 sm:px-7">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="font-mono text-xs text-muted-foreground">{task.identifier}</p>
                <h1 class="mt-1 text-xl font-semibold leading-tight tracking-tight sm:text-2xl">{task.title}</h1>
            </div>
            <div class="flex shrink-0 items-center gap-1">
                {#if canUpdate}<Button type="button" variant="outline" size="sm" class="self-center" onclick={() => { editing = !editing; }}>{editing ? 'Tutup properti' : 'Edit properti'}</Button>{/if}
            </div>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-1.5 text-[11px]">
            <span class={`inline-flex min-h-6 items-center gap-1 whitespace-nowrap rounded-md border border-border/70 bg-background px-1.5 leading-none ${statusColor(task.status)}`}><span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>{task.status_label}</span>
            {#if task.priority_label}<span class="inline-flex min-h-6 items-center gap-1 whitespace-nowrap rounded-md border border-border/70 bg-background px-1.5 leading-none text-muted-foreground"><CircleAlert class={`size-3 ${priorityColor(task.priority ?? '')}`} aria-hidden="true" />{task.priority_label}</span>{/if}
            <PersonChip user={task.assignee} size="size-5" emptyLabel="Belum ada PIC" class="bg-background text-foreground" />
            {#if task.milestone}<span class="inline-flex min-h-6 max-w-40 items-center gap-1 whitespace-nowrap rounded-md border border-border/70 bg-background px-1.5 leading-none text-muted-foreground"><Flag class="size-3 shrink-0 text-slate-500 dark:text-slate-400" aria-hidden="true" /><span class="truncate">{task.milestone.name}</span></span>{/if}
            {#if task.module}<span class="inline-flex min-h-6 max-w-40 items-center gap-1 whitespace-nowrap rounded-md border border-border/70 bg-background px-1.5 leading-none text-muted-foreground"><Grid class="size-3 shrink-0 text-slate-500 dark:text-slate-400" aria-hidden="true" /><span class="truncate">{task.module.name}</span></span>{/if}
            {#if task.due_date}<span class="inline-flex min-h-6 items-center gap-1 whitespace-nowrap rounded-md border border-border/70 bg-background px-1.5 leading-none text-muted-foreground"><Calendar class="size-3 shrink-0 text-slate-500 dark:text-slate-400" aria-hidden="true" />{formatDate(task.due_date, workspaceTimezone)}</span>{/if}
        </div>
    </header>

    {#if project.archived_at}<div class="mx-5 mt-4 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-950 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100" role="status">Project diarsipkan. Task bersifat read-only.</div>{/if}

    {#if canUpdate && editing}
        <section class="mx-5 mt-3 border-b border-border/70 pb-3" aria-label="Properti Task">
            <Form {...TaskController.update.form({ workspace: workspace.id, project: project.id, task: task.id })} class="divide-y divide-border/50">
                {#snippet children({ errors, processing })}
                    <label class="grid gap-1 py-2 sm:grid-cols-[7rem_minmax(0,1fr)] sm:items-center"><span class="text-xs text-muted-foreground">Judul</span><Input name="title" value={task.title} required maxlength={200} class="border-transparent bg-transparent px-2 shadow-none hover:bg-muted/30 focus-visible:bg-background" /></label>
                    <InputError message={errors.title} />
                    <div class="grid gap-x-5 sm:grid-cols-2"><label class="grid gap-1 py-2 sm:grid-cols-[5rem_minmax(0,1fr)] sm:items-center"><span class="text-xs text-muted-foreground">Prioritas</span><select name="priority" value={task.priority ?? ''} class="h-9 min-w-0 rounded-md border border-transparent bg-transparent px-2 text-sm hover:bg-muted/30 focus-visible:border-ring focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring/25"><option value="">Tanpa prioritas</option>{#each priorities as priority (priority.value)}<option value={priority.value}>{priority.label}</option>{/each}</select></label><label class="grid gap-1 py-2 sm:grid-cols-[5rem_minmax(0,1fr)] sm:items-center"><span class="text-xs text-muted-foreground">Deadline</span><Input name="due_date" type="date" value={task.due_date ?? ''} class="border-transparent bg-transparent px-2 shadow-none hover:bg-muted/30 focus-visible:bg-background" /></label></div>
                    <div class="flex justify-end pt-2"><Button type="submit" variant="ghost" size="sm" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan'}</Button></div>
                {/snippet}
            </Form>
        </section>
    {/if}

    <main class="grid w-full min-w-0 max-w-full gap-3 px-5 sm:px-7">
        <section class="min-w-0 border-b border-border/70 py-4" aria-labelledby="description-heading">
            <h2 id="description-heading" class="flex items-center gap-2 text-sm font-semibold"><TextAlignLeft class="size-4 text-muted-foreground" aria-hidden="true" />Deskripsi</h2>
            {#if canUpdate}
                <Form {...TaskController.update.form({ workspace: workspace.id, project: project.id, task: task.id })} class="mt-2 grid gap-3">
                    {#snippet children({ errors, processing })}
                        <TaskRichText value={task.description ?? ''} mentionedUsers={mentionedUsers} members={taggableMembers} uploadFile={canAttach ? uploadTaskFile : undefined} saving={processing} />
                        <InputError message={errors.description} />
                    {/snippet}
                </Form>
            {:else}
                <TaskRichText value={task.description ?? ''} mentionedUsers={mentionedUsers} readonly />
                {#if canAttach && !canUpdate}<Form {...AttachmentController.store.form({ workspace: workspace.id, project: project.id, task: task.id })} class="mt-3" enctype="multipart/form-data"><label class="flex min-h-10 cursor-pointer items-center rounded-md border border-dashed border-border/80 px-3 text-xs text-muted-foreground hover:bg-muted/30">Pilih file untuk dilampirkan<Input name="file" type="file" class="sr-only" onchange={(event) => event.currentTarget.form?.requestSubmit()} /></label></Form>{/if}
            {/if}
            {#if attachments.length > 0}
                <details class="mt-4 border-t border-border/70 pt-3">
                    <summary class="cursor-pointer text-xs font-medium">Lampiran Task ini ({attachments.length})</summary>
                    <ul class="mt-2 grid gap-2 sm:grid-cols-2">
                        {#each richTextAttachments as attachment (attachment.id)}
                            <li class="flex min-w-0 items-start gap-2"><div class="min-w-0 flex-1"><TaskAttachmentPreview {attachment} /></div>{#if canUpdate}<Form {...AttachmentController.destroy.form({ workspace: workspace.id, project: project.id, task: task.id, attachment: attachment.id })}><Button type="submit" variant="ghost" size="icon" class="size-7 shrink-0" aria-label={`Hapus ${attachment.original_name}`} title="Hapus"><TrashCan class="size-3.5" aria-hidden="true" /></Button></Form>{/if}</li>
                        {/each}
                    </ul>
                </details>
            {/if}
        </section>

        <details class="group border-b border-border/70 py-4" aria-labelledby="blockers-heading">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3"><span class="flex items-center gap-2"><CircleAlert class="size-4 text-amber-600 dark:text-amber-400" aria-hidden="true" /><h2 id="blockers-heading" class="text-sm font-semibold">Catat hambatan</h2></span><span class="flex items-center gap-2"><span class="rounded-full bg-muted px-2 py-1 text-[11px] text-muted-foreground">{blockers.filter((blocker) => blocker.status === 'active').length} aktif</span><ChevronDown class="size-4 text-muted-foreground transition-transform group-open:rotate-180" aria-hidden="true" /></span></summary>
            {#if blockers.length > 0}<div class="mt-2 grid gap-2">{#each blockers as blocker (blocker.id)}<article class="rounded-md border border-border/70 p-3 {blocker.status === 'resolved' ? 'opacity-70' : ''}"><div class="flex items-start justify-between gap-3"><div class="min-w-0"><div class="flex items-center gap-2"><span class="text-[11px] font-medium uppercase tracking-wide text-muted-foreground">{blocker.type}</span><span class="rounded-full px-2 py-0.5 text-[11px] {blocker.status === 'active' ? 'bg-rose-500/10 text-rose-700 dark:text-rose-300' : 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'}">{blocker.status === 'active' ? 'Aktif' : 'Selesai'}</span></div><p class="mt-1 text-sm">{blocker.description}</p>{#if blocker.help_needed}<p class="mt-1 text-xs text-muted-foreground">Bantuan: {blocker.help_needed}</p>{/if}{#if blocker.owner}<PersonChip user={blocker.owner} size="size-5" class="mt-2 bg-background" emptyLabel="Penanggung jawab" />{/if}{#if blocker.waiting_on}<p class="mt-1 text-xs text-muted-foreground">Menunggu: {blocker.waiting_on}</p>{/if}</div>{#if canUpdate && blocker.status === 'active'}<Form {...TaskBlockerController.update.form({ workspace: workspace.id, project: project.id, blocker: blocker.id })}><input type="hidden" name="status" value="resolved" /><input type="hidden" name="resolution_note" value="Diselesaikan dari detail Task." /><Button type="submit" variant="outline" size="sm" class="shrink-0">Selesaikan</Button></Form>{/if}</div></article>{/each}</div>{:else}<p class="mt-2 text-xs text-muted-foreground">Belum ada hambatan.</p>{/if}
            {#if canUpdate && blockers.filter((blocker) => blocker.status === 'active').length === 0}
                <Form {...TaskBlockerController.store.form({ workspace: workspace.id, project: project.id, task: task.id })} class="mt-3 overflow-hidden rounded-lg border border-border/70 bg-background transition-colors focus-within:border-ring/60">
                    <textarea name="description" required rows={2} aria-label="Deskripsi hambatan" class="w-full resize-y border-0 bg-transparent px-3 py-3 text-sm leading-6 shadow-none outline-none placeholder:text-muted-foreground focus-visible:ring-0" placeholder="Apa yang menghambat Task ini?" />
                    <textarea name="help_needed" rows={1} aria-label="Bantuan yang dibutuhkan" class="w-full resize-y border-0 border-t border-border/50 bg-transparent px-3 py-2 text-sm shadow-none outline-none placeholder:text-muted-foreground focus-visible:ring-0" placeholder="Tambahkan bantuan atau keputusan yang diperlukan…" />
                    <div class="flex flex-wrap items-center gap-1 border-t border-border/50 px-2 py-1.5">
                        <label class="sr-only" for="task-blocker-type">Jenis hambatan</label>
                        <select id="task-blocker-type" name="type" class="h-8 rounded-md border-0 bg-transparent px-2 text-xs text-muted-foreground outline-none hover:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring"><option value="dependency">Dependency</option><option value="capacity">Kapasitas</option><option value="decision">Keputusan</option><option value="access">Akses</option><option value="other">Lainnya</option></select>
                        <Select value={blockerOwnerId} onValueChange={(value) => { blockerOwnerId = value; }}><SelectTrigger class="h-8 w-fit rounded-full border-transparent bg-transparent px-2 text-xs shadow-none hover:bg-muted/50"><span class="flex min-w-0 items-center gap-1.5">{#if blockerOwner}<UserAvatar user={blockerOwner} size="size-5" label={false} /><span class="max-w-36 truncate">{blockerOwner.name}</span>{:else}<span class="text-muted-foreground">Penanggung jawab</span>{/if}</span></SelectTrigger><SelectContent><SelectItem value="none"><span class="text-muted-foreground">Tanpa penanggung jawab</span></SelectItem>{#each taggableMembers as member (member.id)}<SelectItem value={String(member.id)}><span class="flex items-center gap-2"><UserAvatar user={member} size="size-6" label={false} /><span>{member.name}</span></span></SelectItem>{/each}</SelectContent></Select>
                        <input type="hidden" name="owner_id" value={blockerOwnerId === 'none' ? '' : blockerOwnerId} />
                        <span class="flex-1"></span>
                        <Button type="submit" variant="ghost" size="sm" class="h-8 px-3 text-xs">Catat hambatan</Button>
                    </div>
                </Form>
            {/if}

        </details>

        <details class="group border-b border-border/70 py-4">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3"><span class="flex items-center gap-2"><LinkIcon class="size-4 text-muted-foreground" aria-hidden="true" /><span class="text-sm font-semibold">Relasi Task</span><span class="text-xs text-muted-foreground">{relations.length}</span></span><ChevronDown class="size-4 text-muted-foreground transition-transform group-open:rotate-180" aria-hidden="true" /></summary>
            {#if relations.length > 0}<div class="mt-3 w-full min-w-0 max-w-full divide-y divide-border/60 overflow-hidden rounded-md border border-border/60">{#each relations as relation (relation.id)}<div class="flex w-full min-w-0 items-center justify-between gap-3 overflow-hidden px-3 py-2 hover:bg-muted/40"><Link href={toUrl(TaskController.show({ workspace: workspace.id, project: project.id, task: relation.related_task.id }))} title={`${relation.related_task.identifier} · ${relation.related_task.title}`} class="flex min-w-0 max-w-full flex-1 items-center overflow-hidden text-sm hover:underline"><span class="mr-2 shrink-0 rounded-full bg-muted px-1.5 py-0.5 text-[11px] text-muted-foreground">{relation.type_label}</span><span class="block min-w-0 truncate">{relation.related_task.identifier} · {relation.related_task.title}</span></Link>{#if canManageStructure}<Form {...TaskRelationController.destroy.form({ workspace: workspace.id, project: project.id, task: task.id, relation: relation.id })}><Button type="submit" variant="ghost" size="icon" class="size-7 shrink-0 text-muted-foreground hover:text-destructive" aria-label="Hapus relasi"><TrashCan class="size-3.5" aria-hidden="true" /></Button></Form>{/if}</div>{/each}</div>{:else}<p class="mt-3 text-sm text-muted-foreground">Belum ada relasi.</p>{/if}
            {#if canManageStructure}<Form {...TaskRelationController.store.form({ workspace: workspace.id, project: project.id, task: task.id })} class="mt-3 overflow-visible rounded-lg border border-border/70 bg-background transition-colors focus-within:border-ring/60" onSuccess={() => { relationSearch = ''; relationTaskId = ''; relationPickerOpen = false; }}>
                <div class="relative min-w-0 border-b border-border/50 px-2 py-1.5"><Input aria-label="Cari Task berdasarkan ID atau judul" value={relationSearch} placeholder="Cari Task berdasarkan ID atau judul…" required class="h-8 border-0 bg-transparent px-2 text-sm shadow-none focus-visible:ring-0" oninput={(event) => { relationSearch = (event.currentTarget as HTMLInputElement).value; relationTaskId = ''; relationPickerOpen = true; }} onfocus={() => { relationPickerOpen = true; }} />{#if relationPickerOpen && relationSearch.trim() && !relationTaskId}<div class="absolute inset-x-0 top-full z-20 mt-1 max-h-64 overflow-y-auto rounded-md border border-border bg-popover p-1 shadow-lg">{#if filteredRelatedTasks.length > 0}{#each filteredRelatedTasks as relatedTask (relatedTask.id)}<button type="button" class="flex w-full items-center justify-between gap-3 rounded-sm px-2.5 py-2 text-left text-xs hover:bg-accent" onclick={() => { relationTaskId = relatedTask.id; relationSearch = `${relatedTask.identifier} · ${relatedTask.title}`; relationPickerOpen = false; }}><span class="min-w-0 truncate"><span class="font-mono text-muted-foreground">{relatedTask.identifier}</span> · {relatedTask.title}</span><span class="shrink-0 text-muted-foreground">{relatedTask.status_label}</span></button>{/each}{:else}<p class="px-2.5 py-2 text-xs text-muted-foreground">Task tidak ditemukan.</p>{/if}</div>{/if}<input type="hidden" name="related_task_id" value={relationTaskId} /></div><div class="flex min-w-0 flex-wrap items-center gap-1 px-2 py-1.5"><Select value={relationType} onValueChange={(value) => { relationType = value; }}><SelectTrigger class="h-8 w-fit rounded-md border-transparent bg-transparent px-2 text-xs shadow-none hover:bg-muted/50"><span>{relationType === 'duplicate' ? 'Duplikat dari' : relationType === 'blocks' ? 'Menghalangi' : 'Terkait dengan'}</span></SelectTrigger><SelectContent><SelectItem value="related">Terkait dengan</SelectItem><SelectItem value="duplicate">Duplikat dari</SelectItem><SelectItem value="blocks">Menghalangi</SelectItem></SelectContent></Select><input type="hidden" name="type" value={relationType} /><span class="flex-1"></span><Button type="submit" variant="ghost" size="sm" class="h-8 px-3 text-xs" disabled={!relationTaskId}><Plus class="size-3.5" aria-hidden="true" />Tambah</Button></div></Form>{/if}
        </details>

        <section class="py-5" aria-labelledby="comments-heading">
            <div class="flex items-center justify-between gap-3"><h2 id="comments-heading" class="flex items-center gap-2 text-sm font-semibold"><Chat class="size-4 text-muted-foreground" aria-hidden="true" />Komentar</h2><span class="text-xs text-muted-foreground">{comments.length}</span></div>
            {#if canComment}
                <Form {...CommentController.store.form({ workspace: workspace.id, project: project.id, task: task.id })} class="mt-3 grid gap-2" onSuccess={() => { commentEditorKey += 1; }}>
                    {#snippet children({ errors, processing })}
                        {#key commentEditorKey}
                            <TaskRichText value="" fieldName="body" contentLabel="komentar" placeholder="Tulis komentar..." autosave={false} members={taggableMembers} uploadFile={canAttach ? uploadTaskFile : undefined} saving={processing} />
                        {/key}
                        <InputError message={errors.body} />
                        <div class="flex justify-end"><Button type="submit" variant="ghost" size="sm" class="h-8 px-3 text-xs" disabled={processing}>{processing ? 'Mengirim...' : 'Kirim komentar'}</Button></div>
                    {/snippet}
                </Form>
            {/if}
            {#if comments.length > 0}<div class="mt-4 divide-y divide-border/60 border-t border-border/70">{#each comments as comment (comment.id)}<article class="group flex gap-2.5 py-3"><UserAvatar user={comment.user} size="size-6" label={false} /><div class="min-w-0 flex-1"><div class="flex min-h-6 items-center justify-between gap-3"><div class="flex min-w-0 flex-wrap items-center gap-x-2"><span class="truncate text-xs font-medium text-foreground">{comment.user?.name ?? 'Pengguna'}</span><span class="text-xs text-muted-foreground">{formatDateTime(comment.created_at, workspaceTimezone)}</span></div>{#if comment.can_delete}<Form {...CommentController.destroy.form({ workspace: workspace.id, project: project.id, task: task.id, comment: comment.id })}><Button type="submit" variant="ghost" size="sm" class="h-7 px-2 text-xs text-muted-foreground hover:text-destructive focus-visible:opacity-100 sm:opacity-0 sm:transition-opacity sm:group-hover:opacity-100">Hapus</Button></Form>{/if}</div><div class="mt-1"><TaskRichText value={comment.body} members={taggableMembers} contentLabel="komentar" readonly /></div></div></article>{/each}</div>{:else}<p class="mt-4 text-sm text-muted-foreground">Belum ada komentar.</p>{/if}
        </section>

        <details class="group border-t border-border/70 py-5">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3"><span class="flex items-center gap-2 text-sm font-semibold"><span>Aktivitas</span><span class="font-normal text-muted-foreground">{activities.length}</span></span><ChevronDown class="size-4 text-muted-foreground transition-transform group-open:rotate-180" aria-hidden="true" /></summary>
            {#if activities.length > 0}<ol class="mt-3 divide-y divide-border/50">{#each activities as activity (activity.id)}<li class="flex gap-2.5 py-2.5 first:pt-0 last:pb-0"><UserAvatar user={activity.actor} size="size-5" label={false} /><div class="min-w-0 flex-1"><p class="text-sm leading-5 text-foreground/90">{activity.description ?? activity.action}</p><div class="mt-1 flex flex-wrap items-center gap-x-2 text-xs text-muted-foreground"><span class="font-medium text-foreground/70">{activity.actor?.name ?? 'Sistem'}</span><span aria-hidden="true">·</span><span>{formatDateTime(activity.created_at, workspaceTimezone)}</span></div></div></li>{/each}</ol>{:else}<p class="mt-3 text-sm text-muted-foreground">Belum ada aktivitas.</p>{/if}
        </details>
    </main>
</div>
