<script module lang="ts">
    import { releases } from '@/routes/workspaces/projects';
    export const layout = { breadcrumbs: [{ title: 'Detail Rilis', href: releases(['', '']) }] };
</script>

<script lang="ts">
    import { Form, Link, page } from '@inertiajs/svelte';
    import Calendar from 'carbon-icons-svelte/lib/Calendar.svelte';
    import Close from 'carbon-icons-svelte/lib/Close.svelte';
    import Edit from 'carbon-icons-svelte/lib/Edit.svelte';
    import PackageOpen from 'carbon-icons-svelte/lib/Package.svelte';
    import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
    import ReleaseController from '@/actions/App/Http/Controllers/ReleaseController';
    import TaskController from '@/actions/App/Http/Controllers/TaskController';
    import ModuleController from '@/actions/App/Http/Controllers/ModuleController';
    import MilestoneController from '@/actions/App/Http/Controllers/MilestoneController';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import PersonChip from '@/components/PersonChip.svelte';
    import ProjectProgressSegments from '@/components/ProjectProgressSegments.svelte';
    import ReleaseStatusBadge from '@/components/ReleaseStatusBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { projectBreadcrumbs } from '@/lib/page-header';
    import { toUrl } from '@/lib/utils';

    type Workspace = { id: string; name: string };
    type Project = { id: string; name: string; identifier: string; archived: boolean };
    type Release = { id: string; name: string; description: string | null; target_date: string | null; status: string; tasks_count: number; completed_tasks_count: number };
    type Status = { value: string; label: string };
    type Task = { id: string; identifier: string; title: string; status: string; status_label: string; assignee: { id: number; name: string } | null; due_date: string | null };
    type Module = { id: string; name: string; description: string | null; tasks_count: number };
    type Milestone = { id: string; name: string; target_date: string | null; tasks_count: number };
    type ModuleOption = { id: string; name: string; description: string | null; release_name: string | null };
    type MilestoneOption = { id: string; name: string; target_date: string | null; release_name: string | null };
    let { workspace, project, release, tasks, modules, milestones, availableModules = [], availableMilestones = [], statuses, canManage, canCreateTask }: { workspace: Workspace; project: Project; release: Release; tasks: Task[]; modules: Module[]; milestones: Milestone[]; availableModules?: ModuleOption[]; availableMilestones?: MilestoneOption[]; statuses: Status[]; canManage: boolean; canCreateTask: boolean } = $props();
    let editing = $state(false);
    let selectedStatus = $state('');
    let selectedModule = $state('');
    let selectedMilestone = $state('');
    let choosingModule = $state(false);
    let creatingModule = $state(false);
    let choosingMilestone = $state(false);
    let creatingMilestone = $state(false);
    const progress = $derived(release.tasks_count > 0 ? Math.round((release.completed_tasks_count / release.tasks_count) * 100) : 0);
    const statusDot = (status: string): string => ({
        backlog: 'text-slate-500 dark:text-slate-400',
        in_progress: 'text-amber-600 dark:text-amber-400',
        review: 'text-violet-600 dark:text-violet-400',
        done: 'text-emerald-600 dark:text-emerald-400',
        blocked: 'text-rose-600 dark:text-rose-400',
        canceled: 'text-slate-500 dark:text-slate-400',
    }[status] ?? 'text-muted-foreground');
    const toggleEditing = (): void => {
        selectedStatus = release.status;
        editing = !editing;
    };
</script>

<AppHead title={`${release.name} · ${project.identifier}`} />

<div class="flex min-w-0 flex-col gap-8 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader breadcrumbs={projectBreadcrumbs(page.props.unitContext?.active?.name ?? workspace.name, page.props.unitContext?.active?.id, toUrl(ProjectController.index(workspace.id)), project.name, toUrl(ProjectController.show({ workspace: workspace.id, project: project.id })), 'releases', undefined, page.props.projectContext?.active?.icon)} />

    {#if project.archived}<div class="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100" role="status">Project ini diarsipkan. Rilis bersifat read-only.</div>{/if}

    <section class="border-b border-border/70 pb-7" aria-labelledby="release-heading">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><h1 id="release-heading" class="text-xl font-semibold tracking-tight">{release.name}</h1><ReleaseStatusBadge status={release.status} /></div>{#if !editing && release.description}<p class="mt-2 max-w-2xl text-sm leading-6 text-muted-foreground">{release.description}</p>{/if}</div>
            <div class="flex items-center gap-2">
                {#if !editing && release.target_date}<span class="inline-flex min-h-7 items-center gap-1.5 rounded-md border border-border/70 px-2.5 py-1 text-xs text-muted-foreground"><Calendar class="size-3.5" aria-hidden="true" />Target {release.target_date}</span>{/if}
                {#if canManage}<Button type="button" variant="outline" size="sm" class="gap-1.5" aria-label={editing ? 'Tutup edit rilis' : 'Edit rilis'} onclick={toggleEditing}>{#if editing}<Close class="size-3.5" aria-hidden="true" />Tutup{:else}<Edit class="size-3.5" aria-hidden="true" />Edit Rilis{/if}</Button>{/if}
            </div>
        </div>
        {#if canManage && editing}
            <Form {...ReleaseController.update.form({ workspace: workspace.id, project: project.id, release: release.id })} class="mt-6 grid gap-4 border-t border-border/70 pt-5" onSuccess={() => { editing = false; }}>
                {#snippet children({ errors, processing })}
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2"><Label for="release-name">Nama Rilis</Label><Input id="release-name" name="name" value={release.name} maxlength={120} required /><InputError message={errors.name} /></div>
                        <div class="grid gap-2"><Label for="release-target-date">Target tanggal</Label><Input id="release-target-date" name="target_date" type="date" value={release.target_date ?? ''} /><InputError message={errors.target_date} /></div>
                    </div>
                    <div class="grid gap-2"><Label for="release-status">Status</Label><Select value={selectedStatus} onValueChange={(value) => { selectedStatus = value; }}><SelectTrigger id="release-status" class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-none"><span>{statuses.find((status) => status.value === selectedStatus)?.label ?? 'Pilih status'}</span></SelectTrigger><SelectContent>{#each statuses as status (status.value)}<SelectItem value={status.value}>{status.label}</SelectItem>{/each}</SelectContent></Select><input type="hidden" name="status" value={selectedStatus} required /><InputError message={errors.status} /></div>
                    <div class="grid gap-2"><Label for="release-description">Deskripsi</Label><textarea id="release-description" name="description" rows={4} maxlength={2000} class="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring">{release.description ?? ''}</textarea><InputError message={errors.description} /></div>
                    <div class="flex flex-col-reverse gap-2 border-t border-border/70 pt-4 sm:flex-row sm:justify-end"><Button type="button" variant="ghost" onclick={() => { selectedStatus = release.status; editing = false; }}>Batal</Button><Button type="submit" disabled={processing}>{processing ? 'Menyimpan...' : 'Simpan perubahan'}</Button></div>
                {/snippet}
            </Form>
        {/if}
        <div class="mt-7 border-t border-border/70 pt-5"><div class="flex items-center justify-between text-xs"><span class="text-muted-foreground">Progress Rilis</span><span class="font-medium">{progress}%</span></div><div class="mt-2"><ProjectProgressSegments completed={release.completed_tasks_count} total={release.tasks_count} segments={180} /></div><p class="mt-2 text-xs text-muted-foreground">{release.completed_tasks_count} dari {release.tasks_count} Task selesai</p></div>
    </section>

    <section aria-labelledby="release-tasks-heading">
        <header class="flex flex-col gap-3 border-b border-border/70 pb-3 sm:flex-row sm:items-end sm:justify-between"><div><h2 id="release-tasks-heading" class="text-sm font-semibold">Task dalam Rilis</h2><p class="mt-1 text-xs text-muted-foreground">Buat Task langsung di Rilis ini.</p></div>{#if canCreateTask && !project.archived}<Form {...TaskController.store.form({ workspace: workspace.id, project: project.id })} class="flex w-full gap-2 sm:max-w-md">{#snippet children({ errors, processing })}<input type="hidden" name="release_id" value={release.id} /><div class="min-w-0 flex-1"><Input name="title" required maxlength={200} aria-label="Judul Task baru" placeholder="Nama Task baru…" class="h-9 w-full" /><InputError message={errors.title} /></div><Button type="submit" size="sm" class="shrink-0" disabled={processing}>{processing ? 'Menambahkan…' : 'Tambah Task'}</Button>{/snippet}</Form>{/if}</header>
        {#if tasks.length === 0}<div class="flex min-h-48 flex-col items-center justify-center border-b border-border/70 px-6 py-12 text-center"><PackageOpen class="size-7 text-muted-foreground" aria-hidden="true" /><p class="mt-3 text-sm font-medium">Belum ada Task</p><p class="mt-1 text-sm text-muted-foreground">Task yang ditambahkan ke modul atau milestone rilis ini juga akan tampil di sini.</p></div>{:else}<div class="divide-y divide-border/70 border-b border-border/70">{#each tasks as task (task.id)}<Link href={toUrl(TaskController.show({ workspace: workspace.id, project: project.id, task: task.id }))} class="group grid min-w-0 grid-cols-[auto_minmax(0,1fr)] items-center gap-x-3 gap-y-1.5 px-2 py-3.5 transition-colors hover:bg-muted/25 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring sm:grid-cols-[8rem_5rem_minmax(0,1fr)_auto] sm:px-3"><span class={`inline-flex min-w-0 items-center gap-2 truncate text-xs font-medium ${statusDot(task.status)}`}><span class="flex size-5 shrink-0 items-center justify-center rounded-full border-2 border-current" aria-hidden="true"><span class="size-1.5 rounded-full bg-current"></span></span><span class="truncate">{task.status_label}</span></span><span class="font-mono text-xs text-muted-foreground sm:col-start-2">{task.identifier}</span><span class="min-w-0 truncate text-sm font-medium sm:col-start-3">{task.title}</span><span class="col-span-2 flex min-w-0 items-center gap-2 text-xs text-muted-foreground sm:col-span-1 sm:col-start-4"><PersonChip user={task.assignee} class="min-w-0" /><span class="shrink-0">· {task.due_date ?? 'Tanpa deadline'}</span></span></Link>{/each}</div>{/if}
    </section>

    <div class="grid gap-8 border-t border-border/70 pt-7 lg:grid-cols-2">
        <section aria-labelledby="release-modules-heading"><div class="flex flex-wrap items-center justify-between gap-3 border-b border-border/70 pb-3"><h2 id="release-modules-heading" class="text-sm font-semibold">Modul dalam Rilis</h2>{#if canManage && !project.archived}<div class="flex gap-2"><Button type="button" variant="outline" size="sm" onclick={() => { choosingModule = !choosingModule; creatingModule = false; selectedModule = ''; }}>Pilih Modul</Button><Button type="button" variant="outline" size="sm" onclick={() => { creatingModule = !creatingModule; choosingModule = false; }}>Tambah Modul</Button></div>{/if}</div>{#if canManage && !project.archived && choosingModule}<div class="border-b border-border/70 py-3">{#if availableModules.length > 0}<div class="flex flex-col gap-2 sm:flex-row"><Select value={selectedModule} onValueChange={(value) => { selectedModule = value; }}><SelectTrigger class="h-9 min-w-0 flex-1 rounded-md border border-input bg-background px-3 text-sm shadow-none"><span class={selectedModule ? 'truncate' : 'truncate text-muted-foreground'}>{availableModules.find((module) => module.id === selectedModule)?.name ?? 'Pilih modul untuk ditambahkan'}</span></SelectTrigger><SelectContent>{#each availableModules as module (module.id)}<SelectItem value={module.id}>{module.name}{#if module.release_name} · Dari {module.release_name}{/if}</SelectItem>{/each}</SelectContent></Select><Button type="submit" form="add-release-module" variant="outline" size="sm" disabled={!selectedModule}>Tambahkan</Button></div>{#if selectedModule}{@const module = availableModules.find((item) => item.id === selectedModule)}{#if module}<Form id="add-release-module" {...ModuleController.update.form({ workspace: workspace.id, project: project.id, module: module.id })} class="hidden" onSuccess={() => { selectedModule = ''; choosingModule = false; }}>{#snippet children()}<input type="hidden" name="name" value={module.name} /><input type="hidden" name="description" value={module.description ?? ''} /><input type="hidden" name="release_id" value={release.id} />{/snippet}</Form>{/if}{/if}{:else}<p class="text-sm text-muted-foreground">Belum ada Modul lain di Project ini untuk dipilih.</p>{/if}</div>{/if}{#if canManage && !project.archived && creatingModule}<Form {...ModuleController.store.form({ workspace: workspace.id, project: project.id })} class="grid gap-3 border-b border-border/70 py-4" onSuccess={() => { creatingModule = false; }}>
                {#snippet children({ errors, processing })}<input type="hidden" name="release_id" value={release.id} /><Label class="grid gap-2">Nama Modul<Input name="name" maxlength={120} required /></Label><InputError message={errors.name} /><Label class="grid gap-2">Deskripsi<Input name="description" maxlength={2000} /></Label><InputError message={errors.description} /><div class="flex justify-end gap-2"><Button type="button" variant="ghost" onclick={() => { creatingModule = false; }}>Batal</Button><Button type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan Modul'}</Button></div>{/snippet}
            </Form>{/if}{#if modules.length === 0}<p class="py-8 text-sm text-muted-foreground">Belum ada Modul dalam Rilis ini.</p>{:else}<div class="divide-y divide-border/70">{#each modules as module (module.id)}<div class="flex items-center justify-between gap-3 py-3"><div class="min-w-0"><p class="truncate text-sm font-medium">{module.name}</p>{#if module.description}<p class="truncate text-xs text-muted-foreground">{module.description}</p>{/if}</div><span class="shrink-0 text-xs text-muted-foreground">{module.tasks_count} Task</span></div>{/each}</div>{/if}</section>
        <section aria-labelledby="release-milestones-heading"><div class="flex flex-wrap items-center justify-between gap-3 border-b border-border/70 pb-3"><h2 id="release-milestones-heading" class="text-sm font-semibold">Milestone dalam Rilis</h2>{#if canManage && !project.archived}<div class="flex gap-2"><Button type="button" variant="outline" size="sm" onclick={() => { choosingMilestone = !choosingMilestone; creatingMilestone = false; selectedMilestone = ''; }}>Pilih Milestone</Button><Button type="button" variant="outline" size="sm" onclick={() => { creatingMilestone = !creatingMilestone; choosingMilestone = false; }}>Tambah Milestone</Button></div>{/if}</div>{#if canManage && !project.archived && choosingMilestone}<div class="border-b border-border/70 py-3">{#if availableMilestones.length > 0}<div class="flex flex-col gap-2 sm:flex-row"><Select value={selectedMilestone} onValueChange={(value) => { selectedMilestone = value; }}><SelectTrigger class="h-9 min-w-0 flex-1 rounded-md border border-input bg-background px-3 text-sm shadow-none"><span class={selectedMilestone ? 'truncate' : 'truncate text-muted-foreground'}>{availableMilestones.find((milestone) => milestone.id === selectedMilestone)?.name ?? 'Pilih milestone untuk ditambahkan'}</span></SelectTrigger><SelectContent>{#each availableMilestones as milestone (milestone.id)}<SelectItem value={milestone.id}>{milestone.name}{#if milestone.release_name} · Dari {milestone.release_name}{/if}</SelectItem>{/each}</SelectContent></Select><Button type="submit" form="add-release-milestone" variant="outline" size="sm" disabled={!selectedMilestone}>Tambahkan</Button></div>{#if selectedMilestone}{@const milestone = availableMilestones.find((item) => item.id === selectedMilestone)}{#if milestone}<Form id="add-release-milestone" {...MilestoneController.update.form({ workspace: workspace.id, project: project.id, milestone: milestone.id })} class="hidden" onSuccess={() => { selectedMilestone = ''; choosingMilestone = false; }}>{#snippet children()}<input type="hidden" name="name" value={milestone.name} /><input type="hidden" name="target_date" value={milestone.target_date ?? ''} /><input type="hidden" name="release_id" value={release.id} />{/snippet}</Form>{/if}{/if}{:else}<p class="text-sm text-muted-foreground">Belum ada Milestone lain di Project ini untuk dipilih.</p>{/if}</div>{/if}{#if canManage && !project.archived && creatingMilestone}<Form {...MilestoneController.store.form({ workspace: workspace.id, project: project.id })} class="grid gap-3 border-b border-border/70 py-4" onSuccess={() => { creatingMilestone = false; }}>
                {#snippet children({ errors, processing })}<input type="hidden" name="release_id" value={release.id} /><Label class="grid gap-2">Nama Milestone<Input name="name" maxlength={120} required /></Label><InputError message={errors.name} /><Label class="grid gap-2">Target tanggal<Input name="target_date" type="date" /></Label><InputError message={errors.target_date} /><div class="flex justify-end gap-2"><Button type="button" variant="ghost" onclick={() => { creatingMilestone = false; }}>Batal</Button><Button type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan Milestone'}</Button></div>{/snippet}
            </Form>{/if}{#if milestones.length === 0}<p class="py-8 text-sm text-muted-foreground">Belum ada Milestone dalam Rilis ini.</p>{:else}<div class="divide-y divide-border/70">{#each milestones as milestone (milestone.id)}<div class="flex items-center justify-between gap-3 py-3"><div class="min-w-0"><p class="truncate text-sm font-medium">{milestone.name}</p><p class="text-xs text-muted-foreground">{milestone.target_date ?? 'Tanpa target'}</p></div><span class="shrink-0 text-xs text-muted-foreground">{milestone.tasks_count} Task</span></div>{/each}</div>{/if}</section>
    </div>
</div>
