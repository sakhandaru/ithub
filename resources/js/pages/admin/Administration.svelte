<script module lang="ts">
    import AdminManagementRoute from '@/actions/App/Http/Controllers/AdminManagementController';

    export const layout = {
        breadcrumbs: [{ title: 'Administrasi', href: AdminManagementRoute.url('overview') }],
    };
</script>

<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import AuditIcon from 'carbon-icons-svelte/lib/ListChecked.svelte';
    import Folder from 'carbon-icons-svelte/lib/Folder.svelte';
    import ProjectIcon from 'carbon-icons-svelte/lib/Task.svelte';
    import UserAvatar from 'carbon-icons-svelte/lib/UserAvatarFilled.svelte';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import PersonChip from '@/components/PersonChip.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import AdminManagementController from '@/actions/App/Http/Controllers/AdminManagementController';
    import AdminUserController from '@/actions/App/Http/Controllers/AdminUserController';
    import AdminUserProfileController from '@/actions/App/Http/Controllers/AdminUserProfileController';
    import AdminUserRoleController from '@/actions/App/Http/Controllers/AdminUserRoleController';
    import AdminUserStatusController from '@/actions/App/Http/Controllers/AdminUserStatusController';
    import AdminManagerRelationshipController from '@/actions/App/Http/Controllers/AdminManagerRelationshipController';
    import CapacityProfileController from '@/actions/App/Http/Controllers/CapacityProfileController';
    import ProjectMemberController from '@/actions/App/Http/Controllers/ProjectMemberController';
    import UnitMemberController from '@/actions/App/Http/Controllers/UnitMemberController';
    import AdminPerformanceAccess from '@/components/AdminPerformanceAccess.svelte';

    type User = { id: number; name: string; username: string | null; email: string | null; system_role: 'admin' | 'user' | 'auditor'; is_active: boolean; created_at: string; uses_google_login?: boolean };
    type SelectedUser = User & { units: { id: string; unit_id: string; unit_name: string; workspace_id: string }[]; projects: { id: string; project_id: string; project_name: string; project_identifier: string; workspace_id: string; role_label: string }[]; manager: { id: number; name: string; email: string } | null; capacity: { week_start: string; points: number; reason: string | null } | null };
    type AvailableUnit = { id: string; name: string; workspace_id: string };
    type AvailableProject = { id: string; name: string; identifier: string; workspace_id: string };
    type Stats = { users: number; active_users: number; units: number; projects: number; audit_events: number };
    type Pagination = { current_page: number; last_page: number; total: number; from: number | null; to: number | null; previous_url: string | null; next_url: string | null };

    type Manager = { id: number; name: string; email: string | null };
    let { section, stats = { users: 0, active_users: 0, units: 0, projects: 0, audit_events: 0 }, users = [], usersPagination, selectedUser = null, availableUnits = [], availableProjects = [], managers = [], filters = { search: '', role: '', status: 'all', user: null } }: { section: string; stats?: Stats; users?: User[]; usersPagination: Pagination | null; selectedUser?: SelectedUser | null; availableUnits?: AvailableUnit[]; availableProjects?: AvailableProject[]; managers?: Manager[]; filters?: { search: string; role: string; status: string; user: number | null } } = $props();
    let selectedUnitId = $state('');
    let selectedProjectId = $state('');

    $effect(() => {
        if (!selectedUnitId && availableUnits.length > 0) selectedUnitId = availableUnits[0].id;
        if (!selectedProjectId && availableProjects.length > 0) selectedProjectId = availableProjects[0].id;
    });

    const userUrl = (id: number) => AdminManagementController.url('users', { query: { search: filters.search, role: filters.role, status: filters.status, user: id } });
    const roleLabel = (role: User['system_role']): string => role === 'admin' ? 'Admin' : role === 'auditor' ? 'Auditor' : 'User';
    const initials = (name: string): string => name.split(' ').map((part) => part[0]).slice(0, 2).join('').toUpperCase();
    const unitStoreForm = () => UnitMemberController.store.form({ workspace: availableUnits.find((unit) => unit.id === selectedUnitId)?.workspace_id ?? '', unit: selectedUnitId });
    const projectStoreForm = () => ProjectMemberController.store.form({ workspace: availableProjects.find((project) => project.id === selectedProjectId)?.workspace_id ?? '', project: selectedProjectId });
</script>

<AppHead title="Administrasi" />

<div class="flex min-w-0 flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader breadcrumbs={[{ label: 'Administrasi', href: AdminManagementController.url('overview') }, { label: 'Ringkasan', icon: 'dashboard' }]} />
    {#if section === 'overview'}
        <section class="mt-6" aria-labelledby="admin-overview-title">
            <div class="mb-6">
                <h1 id="admin-overview-title" class="text-xl font-semibold tracking-tight">Ringkasan administrasi</h1>
                <p class="mt-1 text-sm text-muted-foreground">Pengguna, unit, project, dan aktivitas sistem.</p>
            </div>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <Link href={AdminManagementController.url('users')} class="rounded-xl border border-border/70 bg-card p-4 transition-colors hover:bg-accent/30 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring">
                    <div class="flex items-center gap-2 text-xs text-muted-foreground"><UserAvatar class="size-4" aria-hidden="true" />Pengguna aktif</div>
                    <p class="mt-3 text-2xl font-semibold tracking-tight">{stats.active_users}<span class="ml-1 text-sm font-normal text-muted-foreground">/ {stats.users}</span></p>
                    <p class="mt-1 text-xs text-muted-foreground">Kelola akun dan akses</p>
                </Link>
                <Link href={AdminManagementController.url('units')} class="rounded-xl border border-border/70 bg-card p-4 transition-colors hover:bg-accent/30 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring">
                    <div class="flex items-center gap-2 text-xs text-muted-foreground"><Folder class="size-4" aria-hidden="true" />Unit</div>
                    <p class="mt-3 text-2xl font-semibold tracking-tight">{stats.units}</p>
                    <p class="mt-1 text-xs text-muted-foreground">Struktur organisasi</p>
                </Link>
                <div class="rounded-xl border border-border/70 bg-card p-4">
                    <div class="flex items-center gap-2 text-xs text-muted-foreground"><ProjectIcon class="size-4" aria-hidden="true" />Project aktif</div>
                    <p class="mt-3 text-2xl font-semibold tracking-tight">{stats.projects}</p>
                    <p class="mt-1 text-xs text-muted-foreground">Project yang berjalan</p>
                </div>
                <Link href={AdminManagementController.url('audit-log')} class="rounded-xl border border-border/70 bg-card p-4 transition-colors hover:bg-accent/30 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring">
                    <div class="flex items-center gap-2 text-xs text-muted-foreground"><AuditIcon class="size-4" aria-hidden="true" />Audit event</div>
                    <p class="mt-3 text-2xl font-semibold tracking-tight">{stats.audit_events}</p>
                    <p class="mt-1 text-xs text-muted-foreground">Lihat riwayat perubahan</p>
                </Link>
            </div>
        </section>
    {:else if section === 'users'}
        <div class="mt-6 flex flex-col gap-5"><div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end"><div><h2 class="text-lg font-semibold tracking-tight">Pengguna & akses</h2><p class="mt-1 text-sm text-muted-foreground">Kelola identitas login dan keanggotaan organisasi.</p></div><details class="relative"><summary class="flex min-h-10 cursor-pointer list-none items-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground">Tambah pengguna</summary><div class="absolute right-0 z-10 mt-2 w-[min(22rem,calc(100vw-2rem))] rounded-lg border border-border bg-popover p-4 shadow-lg"><p class="text-sm font-semibold">Izinkan pengguna</p><p class="mt-1 text-xs text-muted-foreground">User dapat masuk menggunakan akun Google setelah email ini diizinkan.</p><Form {...AdminUserController.store.form()} class="mt-4 grid gap-3">{#snippet children({ errors, processing })}<div class="grid gap-1.5"><Label for="admin-user-email" class="text-xs">Email</Label><Input id="admin-user-email" name="email" type="email" required placeholder="nama@perusahaan.id" /><InputError message={errors.email} /></div><div class="grid gap-1.5"><Label for="admin-user-role" class="text-xs">Role login</Label><select id="admin-user-role" name="system_role" class="h-10 rounded-md border border-input bg-background px-3 text-sm" required><option value="user">User</option><option value="auditor">Auditor</option><option value="admin">Admin</option></select><InputError message={errors.system_role} /></div><Button type="submit" disabled={processing}>{processing ? 'Menyimpan...' : 'Simpan email'}</Button>{/snippet}</Form></div></details></div><form method="get" action={AdminManagementController.url('users')} class="grid gap-3 rounded-lg border border-border/70 bg-card p-3 sm:grid-cols-[minmax(0,1fr)_9rem_9rem_auto] sm:items-end"><div class="grid gap-1.5"><Label for="user-search" class="text-xs">Cari pengguna</Label><Input id="user-search" name="search" value={filters.search} placeholder="Nama atau email" /></div><div class="grid gap-1.5"><Label for="user-status" class="text-xs">Status</Label><select id="user-status" name="status" value={filters.status} class="h-10 rounded-md border border-input bg-background px-3 text-sm"><option value="active">Aktif</option><option value="inactive">Nonaktif</option><option value="all">Semua</option></select></div><div class="grid gap-1.5"><Label for="user-role" class="text-xs">Role</Label><select id="user-role" name="role" value={filters.role} class="h-10 rounded-md border border-input bg-background px-3 text-sm"><option value="">Semua role</option><option value="admin">Admin</option><option value="user">User</option><option value="auditor">Auditor</option></select></div><Button type="submit" variant="outline" class="min-h-10">Terapkan</Button></form><div class="grid gap-5 xl:grid-cols-[minmax(18rem,0.8fr)_minmax(0,1.4fr)]"><section class="rounded-lg border border-border/70 bg-card"><div class="border-b border-border/70 px-4 py-3"><h3 class="text-sm font-semibold">Daftar pengguna</h3><p class="mt-1 text-xs text-muted-foreground">{users.length} akun sesuai filter.</p></div>{#if users.length === 0}<p class="px-4 py-12 text-center text-sm text-muted-foreground">Tidak ada pengguna yang cocok.</p>{:else}<div class="divide-y divide-border/60">{#each users as user (user.id)}<Link href={userUrl(user.id)} class="flex items-center gap-3 px-4 py-3 hover:bg-muted/40 {selectedUser?.id === user.id ? 'bg-primary/5' : ''}"><PersonChip user={user} size="size-6" class="max-w-40" /><span class="min-w-0 flex-1"><span class="block truncate text-xs text-muted-foreground">{user.email}</span></span><span class="text-right text-[11px] text-muted-foreground"><span class="block">{roleLabel(user.system_role)}</span><span class="block {user.is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-muted-foreground'}">{user.is_active ? 'Aktif' : 'Nonaktif'}</span></span></Link>{/each}</div>{/if}</section><section class="min-w-0 rounded-lg border border-border/70 bg-card">{#if selectedUser}<div class="flex items-center justify-between gap-3 border-b border-border/70 px-4 py-4"><div class="flex min-w-0 items-center gap-3"><PersonChip user={selectedUser} size="size-8" class="shrink-0" /><div class="min-w-0"><p class="text-xs text-muted-foreground">Detail akun</p><p class="truncate text-xs text-muted-foreground">{selectedUser.email}</p></div></div><Form {...AdminUserStatusController.form(selectedUser.id)}>{#snippet children({ processing, errors })}<input type="hidden" name="is_active" value={selectedUser.is_active ? '0' : '1'} /><Button type="submit" variant="outline" class="min-h-9 text-xs" disabled={processing}>{selectedUser.is_active ? 'Nonaktifkan' : 'Aktifkan'}</Button><InputError message={errors.is_active} />{/snippet}</Form></div><div class="grid gap-5 p-4"><Form {...AdminUserProfileController.form(selectedUser.id)} class="grid gap-3 sm:grid-cols-2">{#snippet children({ errors, processing })}<div class="grid gap-1.5"><Label for="selected-user-name" class="text-xs">Nama</Label><Input id="selected-user-name" name="name" value={selectedUser.name} required maxlength={120} /><InputError message={errors.name} /></div><div class="grid gap-1.5"><Label for="selected-user-email" class="text-xs">Email</Label><Input id="selected-user-email" name="email" type="email" value={selectedUser.email} readonly={selectedUser.uses_google_login} required />{#if selectedUser.uses_google_login}<p class="text-xs text-muted-foreground">Email dikelola melalui Google.</p>{/if}<InputError message={errors.email} /></div><div><Button type="submit" variant="outline" class="min-h-9 text-xs" disabled={processing}>Simpan profil</Button></div>{/snippet}</Form><div class="border-t border-border/70 pt-4"><div class="flex items-center justify-between gap-3"><div><h4 class="text-sm font-semibold">Role login</h4><p class="mt-1 text-xs text-muted-foreground">Akses global akun.</p></div><Form {...AdminUserRoleController.form(selectedUser.id)} class="flex gap-2">{#snippet children({ errors, processing })}<select name="system_role" value={selectedUser.system_role} class="h-9 rounded-md border border-input bg-background px-2 text-xs" disabled={processing} required><option value="user">User</option><option value="auditor">Auditor</option><option value="admin">Admin</option></select><Button type="submit" variant="outline" class="min-h-9 text-xs" disabled={processing}>Simpan</Button><InputError message={errors.system_role} />{/snippet}</Form></div></div><div class="grid gap-5 border-t border-border/70 pt-4 lg:grid-cols-2"><div><h4 class="text-sm font-semibold">Unit</h4>{#if selectedUser.units.length === 0}<p class="mt-2 text-sm text-muted-foreground">Belum ada Unit.</p>{:else}<div class="mt-3 grid gap-2">{#each selectedUser.units as membership (membership.id)}<div class="flex items-center justify-between gap-2 rounded-md bg-muted/40 px-3 py-2"><span class="truncate text-sm">{membership.unit_name}</span><Form {...UnitMemberController.destroy.form({ workspace: membership.workspace_id, unit: membership.unit_id, membership: membership.id })}>{#snippet children({ processing })}<Button type="submit" variant="ghost" class="min-h-8 px-2 text-xs text-muted-foreground hover:text-destructive" disabled={processing}>Hapus</Button>{/snippet}</Form></div>{/each}</div>{/if}<Form {...unitStoreForm()} class="mt-3 flex gap-2">{#snippet children({ errors, processing })}<select aria-label="Pilih Unit" class="h-9 min-w-0 flex-1 rounded-md border border-input bg-background px-2 text-xs" bind:value={selectedUnitId} disabled={processing || availableUnits.length === 0} required>{#each availableUnits as availableUnit}<option value={availableUnit.id}>{availableUnit.name}</option>{/each}</select><input type="hidden" name="user_id" value={selectedUser.id} /><Button type="submit" variant="outline" class="min-h-9 px-3 text-xs" disabled={processing || availableUnits.length === 0}>Tambah</Button><InputError message={errors.user_id} />{/snippet}</Form></div><div><h4 class="text-sm font-semibold">Project</h4>{#if selectedUser.projects.length === 0}<p class="mt-2 text-sm text-muted-foreground">Belum ada Project.</p>{:else}<div class="mt-3 grid gap-2">{#each selectedUser.projects as membership (membership.id)}<div class="flex items-center justify-between gap-2 rounded-md bg-muted/40 px-3 py-2"><div class="min-w-0"><p class="truncate text-sm">{membership.project_identifier} · {membership.project_name}</p><p class="text-xs text-muted-foreground">{membership.role_label}</p></div><Form {...ProjectMemberController.destroy.form({ workspace: membership.workspace_id, project: membership.project_id, membership: membership.id })}>{#snippet children({ processing })}<Button type="submit" variant="ghost" class="min-h-8 px-2 text-xs text-muted-foreground hover:text-destructive" disabled={processing}>Hapus</Button>{/snippet}</Form></div>{/each}</div>{/if}<Form {...projectStoreForm()} class="mt-3 flex gap-2">{#snippet children({ errors, processing })}<select aria-label="Pilih Project" class="h-9 min-w-0 flex-1 rounded-md border border-input bg-background px-2 text-xs" bind:value={selectedProjectId} disabled={processing || availableProjects.length === 0} required>{#each availableProjects as availableProject}<option value={availableProject.id}>{availableProject.identifier} · {availableProject.name}</option>{/each}</select><select name="role" aria-label="Role Project" class="h-9 w-32 rounded-md border border-input bg-background px-2 text-xs" disabled={processing} required><option value="contributor">Contributor</option><option value="project_admin">Project Admin</option><option value="commenter">Commenter</option><option value="viewer">Viewer</option></select><input type="hidden" name="user_id" value={selectedUser.id} /><Button type="submit" variant="outline" class="min-h-9 px-3 text-xs" disabled={processing || availableProjects.length === 0}>Tambah</Button><InputError message={errors.user_id} />{/snippet}</Form></div></div></div>{:else}<div class="flex min-h-[28rem] flex-col items-center justify-center px-6 text-center"><h3 class="text-sm font-semibold">Pilih pengguna</h3><p class="mt-1 max-w-xs text-sm text-muted-foreground">Pilih akun dari daftar untuk mengatur profil, role, Unit, dan Project.</p></div>{/if}</section></div></div>
        {#if usersPagination && usersPagination.last_page > 1}
            <nav class="flex flex-wrap items-center justify-between gap-3 border-t border-border/70 py-3 text-xs text-muted-foreground" aria-label="Pagination Pengguna">
                <span>{usersPagination.from ?? 0}–{usersPagination.to ?? 0} dari {usersPagination.total}</span>
                <div class="flex items-center gap-2">
                    {#if usersPagination.previous_url}<Link href={usersPagination.previous_url} preserveScroll class="rounded-md border border-border px-2.5 py-1.5 hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">Sebelumnya</Link>{/if}
                    <span>Halaman {usersPagination.current_page} dari {usersPagination.last_page}</span>
                    {#if usersPagination.next_url}<Link href={usersPagination.next_url} preserveScroll class="rounded-md border border-border px-2.5 py-1.5 hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">Berikutnya</Link>{/if}
                </div>
            </nav>
        {/if}
    {/if}
    {#if section === 'users' && selectedUser}
        <div class="mt-5"><AdminPerformanceAccess user={selectedUser} managers={managers} /></div>
    {/if}
</div>
