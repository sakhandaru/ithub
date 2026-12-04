<script module lang="ts">
    export const layout = { breadcrumbs: [{ title: 'Pengaturan Project' }] };
</script>

<script lang="ts">
    import { Form, Link, page } from '@inertiajs/svelte';
    import { onMount, tick } from 'svelte';
    import { createTable, tableFeatures } from '@tanstack/svelte-table';
    import type { ColumnDef } from '@tanstack/svelte-table';
    import ArrowUpRight from 'carbon-icons-svelte/lib/ArrowUpRight.svelte';
    import Email from 'carbon-icons-svelte/lib/Email.svelte';
    import Trash2 from 'carbon-icons-svelte/lib/TrashCan.svelte';
    import UserMultiple from 'carbon-icons-svelte/lib/UserMultiple.svelte';
    import UserRole from 'carbon-icons-svelte/lib/UserRole.svelte';
    import ProjectMemberController from '@/actions/App/Http/Controllers/ProjectMemberController';
    import ProjectArchiveController from '@/actions/App/Http/Controllers/ProjectArchiveController';
    import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
    import ProjectSettingsController from '@/actions/App/Http/Controllers/ProjectSettingsController';
    import AppHead from '@/components/AppHead.svelte';
    import DataTable from '@/components/DataTable.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import InputError from '@/components/InputError.svelte';
    import PersonChip from '@/components/PersonChip.svelte';
    import PersonSelect from '@/components/PersonSelect.svelte';
    import SettingsTabs from '@/components/SettingsTabs.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { formatDateTime } from '@/lib/format-date';
    import { projectBreadcrumbs } from '@/lib/page-header';
    import { toUrl } from '@/lib/utils';
    import type { ProjectMember, ProjectOption } from '@/types';

    type Workspace = { id: string; name: string };
    type Person = { id: number; name: string; email: string; avatar?: string | null };
    type Unit = { id: string; name: string };
    type Project = {
        id: string;
        name: string;
        icon: string;
        identifier: string;
        description: string | null;
        unit_id: string;
        project_lead_id: number | null;
        default_assignee_id: number | null;
        start_date: string | null;
        target_date: string | null;
        visibility: string;
        archived: boolean;
    };
    type AuditLog = { id: string; action: string; created_at: string; actor: { id: number; name: string } | null };
    type Pagination = { current_page: number; last_page: number; total: number; from: number | null; to: number | null; previous_url: string | null; next_url: string | null };

    let {
        workspace,
        project,
        units,
        members,
        projectMembers,
        auditLogs,
        auditLogPagination,
        canViewAudit,
        roles,
        visibilities,
        canManage,
        canArchive,
        canRestore,
        canDelete,
    }: {
        workspace: Workspace;
        project: Project;
        units: Unit[];
        members: Person[];
        projectMembers: ProjectMember[];
        auditLogs: AuditLog[];
        auditLogPagination: Pagination | null;
        canViewAudit: boolean;
        roles: ProjectOption[];
        visibilities: ProjectOption[];
        canManage: boolean;
        canArchive: boolean;
        canRestore: boolean;
        canDelete: boolean;
    } = $props();
    const workspaceTimezone = $derived(page.props.workspaceContext?.active?.timezone);
    let selectedUnit = $state('');
    let selectedVisibility = $state('');
    let selectedLead = $state('');
    let selectedAssignee = $state('');
    let newProjectMember = $state('');
    let newProjectMemberRole = $state('');
    let projectMemberRoles = $state<Record<string, string>>({});
    let activeSettingsTab = $state('general');
    const settingsTabs = $derived([
        { id: 'general', label: 'Umum' },
        { id: 'members', label: `Anggota · ${projectMembers.length}` },
        ...(canViewAudit ? [{ id: 'audit', label: 'Audit Log' }] : []),
        ...(canArchive || canRestore || canDelete ? [{ id: 'danger', label: 'Danger Zone' }] : []),
    ]);
    let settingsInitialized = false;
    onMount(async () => {
        if (window.location.hash === '#project-danger-zone') {
            activeSettingsTab = 'danger';
            await tick();
            document.getElementById('project-danger-zone')?.scrollIntoView({ block: 'start' });
        }
    });
    $effect(() => {
        if (settingsInitialized) return;
        selectedUnit = project.unit_id;
        selectedVisibility = project.visibility;
        selectedLead = project.project_lead_id ? String(project.project_lead_id) : '';
        selectedAssignee = project.default_assignee_id ? String(project.default_assignee_id) : '';
        newProjectMemberRole = roles[0]?.value ?? '';
        settingsInitialized = true;
    });

    function projectMemberRole(member: ProjectMember): string {
        return projectMemberRoles[member.id] ?? member.role;
    }
    const projectMemberFeatures = tableFeatures({});
    const projectMemberColumns: ColumnDef<typeof projectMemberFeatures, ProjectMember>[] = [
        { accessorFn: (member) => member.user.name, id: 'member', header: 'Anggota' },
        { accessorFn: (member) => member.user.email, id: 'email', header: 'Email' },
        { accessorKey: 'role_label', header: 'Role' },
        { id: 'actions', header: 'Aksi' },
    ];
    const projectMemberHeaderIcons = { member: UserMultiple, email: Email, role_label: UserRole, actions: ArrowUpRight };
    const projectMemberTable = createTable({
        features: projectMemberFeatures,
        columns: projectMemberColumns,
        get data() { return projectMembers; },
        getRowId: (member) => member.id,
    });

    function confirmRemoval(event: MouseEvent, name: string): void {
        if (!window.confirm(`Hapus ${name} dari Project?`)) {
            event.preventDefault();
        }
    }

</script>

<AppHead title={`Pengaturan · ${project.identifier}`} />

<div class="mx-auto flex min-w-0 w-full max-w-7xl flex-col gap-6 px-4 py-5 sm:px-6 lg:gap-8 lg:px-8">
    <PageHeader breadcrumbs={projectBreadcrumbs(page.props.unitContext?.active?.name ?? workspace.name, page.props.unitContext?.active?.id, toUrl(ProjectController.index(workspace.id)), project.name, toUrl(ProjectController.show({ workspace: workspace.id, project: project.id })), 'settings', undefined, page.props.projectContext?.active?.icon)}>
        {#snippet actions()}
            <Button variant="outline" class="h-7 shrink-0 gap-1.5 border-border/80 bg-background px-2.5 text-xs text-muted-foreground" asChild>
                {#snippet children(props)}
                    <Link href={toUrl(ProjectController.show({ workspace: workspace.id, project: project.id }))} {...props}>Lihat Project</Link>
                {/snippet}
            </Button>
        {/snippet}
    </PageHeader>

    {#if project.archived}
        <div class="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100" role="status">
            Project ini diarsipkan dan pengaturan bersifat read-only.
        </div>
    {/if}

    <main class="min-w-0">
        <SettingsTabs tabs={settingsTabs} bind:value={activeSettingsTab} idPrefix="project-settings" label="Pengaturan Project" />

        <div id="project-settings-panel-general" role="tabpanel" aria-labelledby="project-settings-tab-general" tabindex="0" class:hidden={activeSettingsTab !== 'general'} class="outline-none focus-visible:ring-2 focus-visible:ring-ring">
            <section class="max-w-4xl py-2">
                <div class="mb-4 flex items-center justify-between gap-4 rounded-md border border-border/70 bg-muted/30 px-3 py-2.5">
                    <span class="text-sm font-medium">Project ID <span class="ml-1 text-xs font-normal text-muted-foreground">Tidak dapat diubah</span></span>
                    <code id="project-id" class="font-mono text-xs text-muted-foreground">{project.identifier}</code>
                </div>

                {#if canManage && !project.archived}
                    <Form {...ProjectSettingsController.update.form({ workspace: workspace.id, project: project.id })} class="grid gap-4">
                        {#snippet children({ errors, processing })}
                            <div class="grid gap-1.5">
                                <Label for="project-icon">Ikon Project</Label>
                                <div class="flex items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-md bg-muted text-2xl" aria-hidden="true">{project.icon}</span>
                                    <Input id="project-icon" name="icon" value={project.icon} required maxlength={16} class="h-10 w-24 text-center text-xl" aria-describedby="project-icon-help" />
                                </div>
                                <p id="project-icon-help" class="text-xs text-muted-foreground">Masukkan satu emoji. Ikon ini tampil di navigasi dan breadcrumb Project.</p>
                                <InputError message={errors.icon} />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="project-name">Nama Project</Label>
                                <Input id="project-name" name="name" value={project.name} required maxlength={120} class="h-9" />
                                <InputError message={errors.name} />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="project-description">Deskripsi singkat</Label>
                                <textarea id="project-description" name="description" rows={3} class="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm outline-none transition-shadow focus-visible:ring-2 focus-visible:ring-ring">{project.description ?? ''}</textarea>
                                <InputError message={errors.description} />
                            </div>
                            <div class="grid gap-x-4 gap-y-6 sm:grid-cols-2">
                                <div class="grid gap-1.5">
                                    <Label for="project-unit">Unit utama</Label>
                                    <Select value={selectedUnit} onValueChange={(value) => { selectedUnit = value; }}><SelectTrigger id="project-unit" class="h-9 w-full rounded-md border border-border/70 bg-background px-3 text-sm shadow-none focus:ring-2 focus:ring-ring"><span>{units.find((unit) => unit.id === selectedUnit)?.name ?? 'Pilih Unit'}</span></SelectTrigger><SelectContent>{#each units as unit (unit.id)}<SelectItem value={unit.id}>{unit.name}</SelectItem>{/each}</SelectContent></Select><input type="hidden" name="unit_id" value={selectedUnit} required />
                                    <InputError message={errors.unit_id} />
                                </div>
                                <div class="grid gap-1.5">
                                    <Label for="project-visibility">Visibility</Label>
                                    <Select value={selectedVisibility} onValueChange={(value) => { selectedVisibility = value; }}><SelectTrigger id="project-visibility" class="h-9 w-full rounded-md border border-border/70 bg-background px-3 text-sm shadow-none focus:ring-2 focus:ring-ring"><span>{visibilities.find((visibility) => visibility.value === selectedVisibility)?.label ?? 'Pilih visibility'}</span></SelectTrigger><SelectContent>{#each visibilities as visibility}<SelectItem value={visibility.value}>{visibility.label}</SelectItem>{/each}</SelectContent></Select><input type="hidden" name="visibility" value={selectedVisibility} required />
                                    <InputError message={errors.visibility} />
                                </div>
                                <div class="grid gap-1.5">
                                    <Label for="project-lead">Project Lead</Label>
                                    <PersonSelect bind:value={selectedLead} {members} id="project-lead" name="project_lead_id" placeholder="Pilih Project Lead" class="h-9 text-sm" />
                                    <InputError message={errors.project_lead_id} />
                                </div>
                                <div class="grid gap-1.5">
                                    <Label for="default-assignee">PIC default</Label>
                                    <PersonSelect bind:value={selectedAssignee} {members} id="default-assignee" name="default_assignee_id" emptyOption={{ value: '', label: 'Tidak ada PIC' }} placeholder="Pilih PIC" class="h-9 text-sm" />
                                    <InputError message={errors.default_assignee_id} />
                                </div>
                                <div class="grid gap-1.5">
                                    <Label for="start-date">Tanggal mulai</Label>
                                    <Input id="start-date" name="start_date" type="date" value={project.start_date ?? ''} class="h-9 text-sm" />
                                    <InputError message={errors.start_date} />
                                </div>
                                <div class="grid gap-1.5">
                                    <Label for="target-date">Target selesai</Label>
                                    <Input id="target-date" name="target_date" type="date" value={project.target_date ?? ''} class="h-9 text-sm" />
                                    <InputError message={errors.target_date} />
                                </div>
                            </div>
                            <div class="flex justify-end"><Button type="submit" class="h-9 px-3 text-xs" disabled={processing}>{processing ? 'Menyimpan...' : 'Simpan perubahan'}</Button></div>
                        {/snippet}
                    </Form>
                {:else if project.archived}
                    <p class="mt-5 rounded-md bg-muted/40 px-3 py-2.5 text-sm text-muted-foreground">Pulihkan Project untuk mengubah pengaturannya.</p>
                {/if}
        </section>
        </div>

        {#if canArchive || canRestore || canDelete}
            <div id="project-settings-panel-danger" role="tabpanel" aria-labelledby="project-settings-tab-danger" tabindex="0" class:hidden={activeSettingsTab !== 'danger'} class="outline-none focus-visible:ring-2 focus-visible:ring-ring">
            <section id="project-danger-zone" class="max-w-4xl scroll-mt-6 py-2">
                {#if project.archived}
                    <p class="text-sm text-muted-foreground">Pulihkan Project agar kembali muncul di daftar Project aktif.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        {#if canRestore}
                            <Form {...ProjectArchiveController.restore.form({ workspace: workspace.id, project: project.id })}>
                                <Button type="submit" variant="outline" class="border-emerald-300 text-emerald-700 hover:bg-emerald-50 dark:border-emerald-800 dark:text-emerald-300 dark:hover:bg-emerald-950/30">Pulihkan Project</Button>
                            </Form>
                        {/if}
                        {#if canDelete}
                            <Form {...ProjectArchiveController.destroy.form({ workspace: workspace.id, project: project.id })}>
                                <Button type="submit" variant="outline" class="border-destructive/40 text-destructive hover:bg-destructive/10" onclick={(event) => { if (!window.confirm(`Hapus Project ${project.name} secara permanen? Semua Task dan data terkait akan dihapus.`)) event.preventDefault(); }}>Hapus Project</Button>
                            </Form>
                        {/if}
                    </div>
                {:else}
                    <p class="text-sm text-muted-foreground">Arsipkan Project jika sudah tidak digunakan. Data dan Task tidak akan dihapus.</p>
                    {#if canArchive}
                        <Form {...ProjectArchiveController.archive.form({ workspace: workspace.id, project: project.id })} class="mt-4">
                            <Button type="submit" variant="outline" class="border-destructive/40 text-destructive hover:bg-destructive/10" onclick={(event) => { if (!window.confirm(`Arsipkan Project ${project.name}?`)) event.preventDefault(); }}>Arsipkan Project</Button>
                        </Form>
                    {/if}
                {/if}
            </section>
            </div>
        {/if}

    {#if canViewAudit}
        <div id="project-settings-panel-audit" role="tabpanel" aria-labelledby="project-settings-tab-audit" tabindex="0" class:hidden={activeSettingsTab !== 'audit'} class="outline-none focus-visible:ring-2 focus-visible:ring-ring">
        <section class="max-w-4xl py-2">
            {#if auditLogs.length === 0}<p class="text-sm text-muted-foreground">Belum ada Audit Log.</p>{:else}<ol class="grid gap-3 border-l pl-4">{#each auditLogs as log (log.id)}<li><p class="text-sm font-medium">{log.action}</p><div class="mt-1 flex items-center gap-2 text-xs text-muted-foreground"><PersonChip user={log.actor} size="size-4" emptyLabel="Sistem" /><span aria-hidden="true">·</span><span>{formatDateTime(log.created_at, workspaceTimezone)}</span></div></li>{/each}</ol>{/if}
            {#if auditLogPagination && auditLogPagination.last_page > 1}
                <nav class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-border/70 pt-3 text-xs text-muted-foreground" aria-label="Pagination Audit Log">
                    <span>{auditLogPagination.from ?? 0}–{auditLogPagination.to ?? 0} dari {auditLogPagination.total} event</span>
                    <div class="flex items-center gap-2">
                        {#if auditLogPagination.previous_url}<Link href={auditLogPagination.previous_url} preserveScroll class="rounded-md border border-border px-2.5 py-1.5 hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">Sebelumnya</Link>{/if}
                        <span>Halaman {auditLogPagination.current_page} dari {auditLogPagination.last_page}</span>
                        {#if auditLogPagination.next_url}<Link href={auditLogPagination.next_url} preserveScroll class="rounded-md border border-border px-2.5 py-1.5 hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">Berikutnya</Link>{/if}
                    </div>
                </nav>
            {/if}
        </section>
        </div>
    {/if}

        <div id="project-settings-panel-members" role="tabpanel" aria-labelledby="project-settings-tab-members" tabindex="0" class:hidden={activeSettingsTab !== 'members'} class="outline-none focus-visible:ring-2 focus-visible:ring-ring">
        <section class="py-2">
            {#if canManage}
                <Form {...ProjectMemberController.store.form({ workspace: workspace.id, project: project.id })} class="mb-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_12rem_auto] sm:items-end">
                    {#snippet children({ errors, processing })}
                        <div class="grid gap-2">
                            <Label for="member-user">Anggota</Label>
                            <PersonSelect bind:value={newProjectMember} {members} id="member-user" name="user_id" placeholder="Pilih anggota Workspace" class="h-9 text-sm" />
                            <InputError message={errors.user_id} />
                        </div>
                        <div class="grid gap-2">
                            <Label for="member-role">Role</Label>
                            <Select value={newProjectMemberRole} onValueChange={(value) => { newProjectMemberRole = value; }}>
                                <SelectTrigger id="member-role" class="h-9 w-full rounded-md border border-border/70 bg-surface-2/70 px-3 text-sm shadow-none"><span>{roles.find((role) => role.value === newProjectMemberRole)?.label ?? 'Pilih role'}</span></SelectTrigger>
                                <SelectContent>{#each roles as role}<SelectItem value={role.value}>{role.label}</SelectItem>{/each}</SelectContent>
                            </Select>
                            <input type="hidden" name="role" value={newProjectMemberRole} required />
                            <InputError message={errors.role} />
                        </div>
                        <Button type="submit" class="h-9 px-3 text-xs" disabled={processing}>Tambah</Button>
                    {/snippet}
                </Form>
            {/if}

            <DataTable table={projectMemberTable} caption="Daftar anggota Project" headerIcons={projectMemberHeaderIcons} wrapperClass="overflow-hidden rounded-lg border border-border/70 bg-card" tableClass="w-full min-w-[52rem] table-fixed border-collapse text-left text-xs" headerClass="border-b border-border/70 bg-muted/25 px-3 py-2 text-xs font-medium text-muted-foreground first:border-l-0 border-l border-border/60">
                {#snippet children(row)}
                    {@const member = row.original}
                    <tr class="group border-b border-border/60 transition-colors last:border-b-0 hover:bg-muted/25">
                                <td class="w-[24%] px-3 py-2"><PersonChip user={member.user} size="size-5" class="max-w-44" /></td>
                                <td class="w-[29%] border-l border-border/60 px-3 py-2">
                                    <span class="block truncate text-muted-foreground">{member.user.email}</span>
                                </td>
                                <td class="w-[18%] border-l border-border/60 px-3 py-2">
                                    <span>{member.role_label}</span>
                                </td>
                                <td class="w-[29%] border-l border-border/60 px-3 py-2 text-right">
                                    <div class="flex items-center justify-end gap-2 whitespace-nowrap">
                                        {#if canManage}
                                            <Form {...ProjectMemberController.update.form({ workspace: workspace.id, project: project.id, membership: member.id })} class="flex items-center gap-2">
                                                {#snippet children({ errors, processing, submit })}
                                                    <Select value={projectMemberRole(member)} onValueChange={(value) => { projectMemberRoles[member.id] = value; queueMicrotask(() => submit()); }}>
                                                        <SelectTrigger class="h-8 w-32 rounded-md border border-border/70 bg-surface-2/70 px-3 text-xs shadow-none" disabled={processing}><span>{roles.find((role) => role.value === projectMemberRole(member))?.label ?? member.role_label}</span></SelectTrigger>
                                                        <SelectContent>{#each roles as role}<SelectItem value={role.value}>{role.label}</SelectItem>{/each}</SelectContent>
                                                    </Select>
                                                    <input type="hidden" name="role" value={projectMemberRole(member)} />
                                                    <InputError message={errors.role} />
                                                {/snippet}
                                            </Form>
                                            <Form {...ProjectMemberController.destroy.form({ workspace: workspace.id, project: project.id, membership: member.id })} options={{ preserveScroll: true }}>
                                                {#snippet children({ processing })}
                                                    <Button type="submit" variant="ghost" size="icon" class="size-8 text-destructive hover:text-destructive" disabled={processing} aria-label={`Hapus ${member.user.name}`} onclick={(event) => confirmRemoval(event, member.user.name)}><Trash2 class="size-4" aria-hidden="true" /></Button>
                                                {/snippet}
                                            </Form>
                                        {/if}
                                    </div>
                                </td>
                    </tr>
                {/snippet}
                {#snippet footer()}
                    <div class="border-t border-border/70 px-3 py-2 text-[11px] text-muted-foreground">Menampilkan {projectMembers.length === 0 ? 0 : 1}–{projectMembers.length} dari {projectMembers.length} anggota Project</div>
                {/snippet}
            </DataTable>
        </section>
        </div>
    </main>
</div>
