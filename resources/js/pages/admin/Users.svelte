<script module lang="ts">
    import AdminManagementRoute from '@/actions/App/Http/Controllers/AdminManagementController';

    export const layout = {
        breadcrumbs: [{ title: 'Administrasi', href: AdminManagementRoute.url('overview') }],
    };
</script>

<script lang="ts">
    import { createPaginatedRowModel, createTable, createTableState, rowPaginationFeature, tableFeatures } from '@tanstack/svelte-table';
    import type { ColumnDef } from '@tanstack/svelte-table';
    import { Form, Link, router } from '@inertiajs/svelte';
    import ChevronDown from 'carbon-icons-svelte/lib/ChevronDown.svelte';
    import ChevronLeft from 'carbon-icons-svelte/lib/ChevronLeft.svelte';
    import ChevronRight from 'carbon-icons-svelte/lib/ChevronRight.svelte';
    import ChevronUp from 'carbon-icons-svelte/lib/ChevronUp.svelte';
    import Check from 'carbon-icons-svelte/lib/Checkmark.svelte';
    import Filter from 'carbon-icons-svelte/lib/Filter.svelte';
    import UserAvatar from 'carbon-icons-svelte/lib/UserAvatarFilled.svelte';
    import Calendar from 'carbon-icons-svelte/lib/Calendar.svelte';
    import Search from 'carbon-icons-svelte/lib/Search.svelte';
    import Reset from 'carbon-icons-svelte/lib/Reset.svelte';
    import TrashCan from 'carbon-icons-svelte/lib/TrashCan.svelte';
    import AppHead from '@/components/AppHead.svelte';
    import AdminPerformanceAccess from '@/components/AdminPerformanceAccess.svelte';
    import DataTable from '@/components/DataTable.svelte';
    import InputError from '@/components/InputError.svelte';
    import PersonChip from '@/components/PersonChip.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import { Button } from '@/components/ui/button';
    import { Dialog, DialogClose, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import AdminManagementController from '@/actions/App/Http/Controllers/AdminManagementController';
    import AdminUserProfileController from '@/actions/App/Http/Controllers/AdminUserProfileController';
    import AdminUserPasswordController from '@/actions/App/Http/Controllers/AdminUserPasswordController';
    import AdminUserRoleController from '@/actions/App/Http/Controllers/AdminUserRoleController';
    import AdminUserPermissionController from '@/actions/App/Http/Controllers/AdminUserPermissionController';
    import AdminUserStatusController from '@/actions/App/Http/Controllers/AdminUserStatusController';
    import AdminUserController from '@/actions/App/Http/Controllers/AdminUserController';
    import ProjectMemberController from '@/actions/App/Http/Controllers/ProjectMemberController';
    import UnitMemberController from '@/actions/App/Http/Controllers/UnitMemberController';
    import { formatDateTime } from '@/lib/format-date';

    type User = { id: number; name: string; username: string | null; email: string | null; system_role: 'admin' | 'user' | 'auditor'; is_active: boolean; created_at: string; uses_google_login?: boolean };
    type SelectedUser = User & {
        can_create_projects: boolean;
        units: { id: string; unit_id: string; unit_name: string; workspace_id: string }[];
        projects: { id: string; project_id: string; project_name: string; project_identifier: string; workspace_id: string; role_label: string }[];
        manager: { id: number; name: string; email: string | null } | null;
        capacity: { week_start: string; points: number; reason: string | null } | null;
    };
    type AvailableUnit = { id: string; name: string; workspace_id: string };
    type AvailableProject = { id: string; name: string; identifier: string; workspace_id: string };
    type Manager = { id: number; name: string; email: string | null };
    type Pagination = { current_page: number; last_page: number; total: number; from: number | null; to: number | null; previous_url: string | null; next_url: string | null };
    type SortKey = 'name' | 'identity' | 'role' | 'status' | 'created_at';
    type SortDirection = 'asc' | 'desc';

    let {
        users = [],
        usersPagination = null,
        selectedUser = null,
        availableUnits = [],
        availableProjects = [],
        managers = [],
        filters = { search: '', role: '', status: 'all', user: null },
    }: {
        users?: User[];
        usersPagination: Pagination | null;
        selectedUser?: SelectedUser | null;
        availableUnits?: AvailableUnit[];
        availableProjects?: AvailableProject[];
        managers?: Manager[];
        filters?: { search: string; role: string; status: string; user: number | null };
    } = $props();

    let sortKey = $state<SortKey>('name');
    let sortDirection = $state<SortDirection>('asc');
    let roleFilter = $state(filters.role || 'all');
    let statusFilter = $state(filters.status || 'all');
    let selectedUnitId = $state(availableUnits[0]?.id ?? '');
    let selectedProjectId = $state(availableProjects[0]?.id ?? '');
    let deleteDialogOpen = $state(false);

    const userFeatures = tableFeatures({
        rowPaginationFeature,
        paginatedRowModel: createPaginatedRowModel(),
    });
    const userColumns = [
        { accessorKey: 'name', header: 'Pengguna', id: 'name' },
        { accessorKey: 'identity', header: 'Username / email', id: 'identity' },
        { accessorKey: 'role', header: 'Role', id: 'role' },
        { accessorKey: 'status', header: 'Status', id: 'status' },
        { accessorKey: 'created_at', header: 'Bergabung', id: 'created_at' },
        { accessorKey: 'actions', header: 'Aksi', id: 'actions' },
    ] as ColumnDef<typeof userFeatures, User>[];

    const filteredUsers = $derived(users.filter((user) =>
        (roleFilter === 'all' || user.system_role === roleFilter)
        && (statusFilter === 'all' || (statusFilter === 'active' ? user.is_active : !user.is_active)),
    ));
    const sortedUsers = $derived.by(() => [...filteredUsers].sort((left, right) => {
        const result = sortValue(left, sortKey).localeCompare(sortValue(right, sortKey), undefined, { numeric: true, sensitivity: 'base' });

        return sortDirection === 'asc' ? result : -result;
    }));
    const [userPagination, setUserPagination] = createTableState({ pageIndex: 0, pageSize: 10 });
    const userTable = createTable({
        features: userFeatures,
        get columns() { return userColumns; },
        get data() { return sortedUsers; },
        state: { get pagination() { return userPagination(); } },
        onPaginationChange: setUserPagination,
        getRowId: (user) => String(user.id),
    });

    function sortValue(user: User, key: SortKey): string {
        return key === 'name' ? user.name
            : key === 'identity' ? `${user.username ?? ''} ${user.email ?? ''}`
                : key === 'role' ? user.system_role
                    : key === 'status' ? (user.is_active ? 'Aktif' : 'Menunggu')
                        : user.created_at;
    }

    function sortColumn(key: SortKey): void {
        if (sortKey === key) {
            sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
            return;
        }

        sortKey = key;
        sortDirection = 'asc';
    }

    function userUrl(id?: number): string {
        return AdminManagementController.url('users', { query: { search: filters.search, role: roleFilter === 'all' ? '' : roleFilter, status: statusFilter, ...(id ? { user: id } : {}) } });
    }

    function closeDialog(): void {
        router.get(userUrl(), {}, { preserveScroll: true, preserveState: false });
    }

    function roleLabel(role: User['system_role']): string {
        return role === 'admin' ? 'Admin' : role === 'auditor' ? 'Auditor' : 'User';
    }

    const unitStoreForm = () => UnitMemberController.store.form({ workspace: availableUnits.find((unit) => unit.id === selectedUnitId)?.workspace_id ?? '', unit: selectedUnitId });
    const projectStoreForm = () => ProjectMemberController.store.form({ workspace: availableProjects.find((project) => project.id === selectedProjectId)?.workspace_id ?? '', project: selectedProjectId });
</script>

<AppHead title="Pengguna & akses" />

<div class="flex min-w-0 flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader breadcrumbs={[{ label: 'Administrasi', href: AdminManagementController.url('overview') }, { label: 'Pengguna', icon: 'user', count: usersPagination?.total ?? users.length }]}>
        {#snippet actions()}
            <form method="get" action={AdminManagementController.url('users')} class="relative h-7 w-52 sm:w-60">
                <label for="admin-user-search" class="sr-only">Cari pengguna</label>
                <Search class="pointer-events-none absolute left-2.5 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                <input id="admin-user-search" name="search" type="search" value={filters.search} placeholder="Cari pengguna..." class="h-7 w-full rounded-md border border-border/80 bg-background pl-8 pr-8 text-xs outline-none transition-colors placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20" />
                <input type="hidden" name="role" value={roleFilter === 'all' ? '' : roleFilter} />
                <input type="hidden" name="status" value={statusFilter} />
                {#if filters.search}<Link href={AdminManagementController.url('users', { query: { role: roleFilter === 'all' ? '' : roleFilter, status: statusFilter } })} class="absolute right-1 top-1/2 inline-flex size-6 -translate-y-1/2 items-center justify-center rounded-sm text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" aria-label="Hapus pencarian"><Reset class="size-3.5" aria-hidden="true" /></Link>{:else}<button type="submit" class="absolute right-1 top-1/2 inline-flex size-6 -translate-y-1/2 items-center justify-center rounded-sm text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" aria-label="Cari pengguna"><Search class="size-3.5" aria-hidden="true" /></button>{/if}
            </form>
        {/snippet}
    </PageHeader>

    <section class="overflow-hidden rounded-lg border border-border/70 bg-card" aria-label="Daftar pengguna">
    <DataTable table={userTable} caption="Daftar pengguna" headerIcons={{ name: UserAvatar, created_at: Calendar }} wrapperClass="overflow-hidden" tableClass="w-full min-w-[70rem] border-collapse text-left text-xs" headerClass="border-b border-border/70 bg-muted/25 px-3 py-2.5 text-xs font-medium text-muted-foreground first:border-l-0 border-l border-border/60">
        {#snippet empty()}
            <div class="flex min-h-48 flex-col items-center justify-center px-6 py-12 text-center">
                <Search class="size-6 text-muted-foreground" aria-hidden="true" />
                <p class="mt-3 text-sm font-medium">{users.length ? 'Pengguna tidak ditemukan' : 'Belum ada pengguna'}</p>
                {#if users.length}<p class="mt-1 text-sm text-muted-foreground">Coba ubah pencarian atau filter.</p>{/if}
            </div>
        {/snippet}
        {#snippet headerActions(columnId)}
            {#if ['name', 'identity', 'role', 'status', 'created_at'].includes(columnId)}
                <button type="button" class="inline-flex size-5 items-center justify-center rounded-sm text-muted-foreground hover:bg-muted hover:text-foreground {sortKey === columnId ? 'text-foreground' : ''}" aria-label={`Urutkan ${columnId}`} onclick={(event) => { event.stopPropagation(); sortColumn(columnId as SortKey); }}>
                    {#if sortKey === columnId && sortDirection === 'desc'}<ChevronDown class="size-3" aria-hidden="true" />{:else}<ChevronUp class="size-3" aria-hidden="true" />{/if}
                </button>
            {/if}
            {#if columnId === 'role' || columnId === 'status'}
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        {#snippet children(props)}
                            <button {...props} type="button" class="inline-flex size-5 items-center justify-center rounded-sm text-muted-foreground hover:bg-muted hover:text-foreground" aria-label={`Filter ${columnId}`}><Filter class="size-3" aria-hidden="true" /></button>
                        {/snippet}
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="start" class="w-44 p-1">
                        {#if columnId === 'role'}
                            {#each [['all', 'Semua role'], ['admin', 'Admin'], ['user', 'User'], ['auditor', 'Auditor']] as option}
                                <DropdownMenuItem class={roleFilter === option[0] ? 'bg-muted' : ''} onclick={() => roleFilter = option[0]}>{#if roleFilter === option[0]}<Check class="size-3.5" />{/if}{option[1]}</DropdownMenuItem>
                            {/each}
                        {:else}
                            {#each [['all', 'Semua status'], ['active', 'Aktif'], ['inactive', 'Menunggu']] as option}
                                <DropdownMenuItem class={statusFilter === option[0] ? 'bg-muted' : ''} onclick={() => statusFilter = option[0]}>{#if statusFilter === option[0]}<Check class="size-3.5" />{/if}{option[1]}</DropdownMenuItem>
                            {/each}
                        {/if}
                    </DropdownMenuContent>
                </DropdownMenu>
            {/if}
        {/snippet}
        {#snippet children(row)}
            {@const user = row.original}
            <tr class="border-b border-border/60 transition-colors last:border-b-0 hover:bg-muted/25">
                <td class="px-3 py-2.5"><PersonChip user={user} size="size-4" class="max-w-52" /></td>
                <td class="border-l border-border/60 px-3 py-2.5"><span class="block font-medium">{user.username ?? '—'}</span><span class="block truncate text-muted-foreground">{user.email ?? 'Tanpa email'}</span></td>
                <td class="border-l border-border/60 px-3 py-2.5">{roleLabel(user.system_role)}</td>
                <td class="border-l border-border/60 px-3 py-2.5"><span class={user.is_active ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'}>{user.is_active ? 'Aktif' : 'Menunggu approval'}</span></td>
                <td class="border-l border-border/60 px-3 py-2.5 text-muted-foreground"><span class="inline-flex items-center gap-1.5"><Calendar class="size-3.5" aria-hidden="true" />{formatDateTime(user.created_at)}</span></td>
                <td class="border-l border-border/60 px-3 py-2.5"><Link href={userUrl(user.id)} class="inline-flex min-h-8 items-center rounded-md border border-border/80 px-2.5 text-xs font-medium hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">Aksi</Link></td>
            </tr>
        {/snippet}
        {#snippet footer()}
            {@const pagination = userPagination()}
            {@const firstUser = sortedUsers.length === 0 ? 0 : pagination.pageIndex * pagination.pageSize + 1}
            {@const lastUser = Math.min((pagination.pageIndex + 1) * pagination.pageSize, sortedUsers.length)}
            <div class="flex flex-col gap-2 border-t border-border/70 px-3 py-2.5 text-[11px] text-muted-foreground sm:flex-row sm:items-center sm:justify-between"><span>Menampilkan {firstUser}–{lastUser} dari {sortedUsers.length} pengguna</span><div class="flex items-center gap-2"><Select value={String(pagination.pageSize)} onValueChange={(value) => userTable.setPageSize(Number(value))}><SelectTrigger class="h-8 min-w-[112px] px-2 text-xs" aria-label="Pengguna per halaman">{pagination.pageSize} / halaman</SelectTrigger><SelectContent><SelectItem value="10">10 / halaman</SelectItem><SelectItem value="25">25 / halaman</SelectItem><SelectItem value="50">50 / halaman</SelectItem></SelectContent></Select><span class="whitespace-nowrap">{pagination.pageIndex + 1} / {userTable.getPageCount()}</span><button type="button" class="inline-flex size-8 items-center justify-center rounded-md border border-border/80 hover:bg-muted disabled:pointer-events-none disabled:opacity-40" aria-label="Halaman sebelumnya" disabled={!userTable.getCanPreviousPage()} onclick={() => userTable.previousPage()}><ChevronLeft class="size-4" /></button><button type="button" class="inline-flex size-8 items-center justify-center rounded-md border border-border/80 hover:bg-muted disabled:pointer-events-none disabled:opacity-40" aria-label="Halaman berikutnya" disabled={!userTable.getCanNextPage()} onclick={() => userTable.nextPage()}><ChevronRight class="size-4" /></button></div></div>
        {/snippet}
    </DataTable>
    </section>
</div>

<Dialog open={selectedUser !== null} onOpenChange={(open) => { if (!open) closeDialog(); }}>
    <DialogContent class="max-h-[92vh] max-w-5xl overflow-y-auto p-0">
        {#if selectedUser}
            <div class="border-b border-border/70 px-5 py-4 sm:px-6"><div class="flex items-start justify-between gap-4"><div class="flex min-w-0 items-center gap-3"><PersonChip user={selectedUser} size="size-8" class="shrink-0" /><div class="min-w-0"><DialogTitle class="truncate">{selectedUser.name}</DialogTitle><DialogDescription class="truncate">{selectedUser.username ?? selectedUser.email ?? 'Tanpa identitas login'}</DialogDescription></div></div><DialogClose class="inline-flex min-h-9 items-center rounded-md border border-border/80 px-3 text-xs font-medium hover:bg-muted">Tutup</DialogClose></div></div>
            <div class="grid gap-6 p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3"><div><p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Status akun</p><p class={selectedUser.is_active ? 'mt-1 text-sm font-medium text-emerald-600 dark:text-emerald-400' : 'mt-1 text-sm font-medium text-amber-600 dark:text-amber-400'}>{selectedUser.is_active ? 'Aktif' : 'Menunggu approval'}</p></div><div class="flex flex-wrap items-center gap-2"><Form {...AdminUserStatusController.form(selectedUser.id)}>{#snippet children({ processing, errors })}<input type="hidden" name="is_active" value={selectedUser.is_active ? '0' : '1'} /><Button type="submit" variant="outline" class="min-h-9 text-xs" disabled={processing}>{selectedUser.is_active ? 'Nonaktifkan' : 'Aktifkan'}</Button><InputError message={errors.is_active} />{/snippet}</Form><Button type="button" variant="destructive" class="min-h-9 text-xs" onclick={() => deleteDialogOpen = true}><TrashCan class="size-3.5" aria-hidden="true" />Hapus pengguna</Button></div></div>
                <section class="grid gap-4 rounded-lg border border-border/70 p-4"><div><h3 class="text-sm font-semibold">Profil</h3><p class="mt-1 text-xs text-muted-foreground">Identitas yang digunakan di seluruh aplikasi.</p></div><Form {...AdminUserProfileController.form(selectedUser.id)} class="grid gap-3 sm:grid-cols-2">{#snippet children({ errors, processing })}<div class="grid gap-1.5"><Label for="selected-user-name" class="text-xs">Nama</Label><Input id="selected-user-name" name="name" value={selectedUser.name} required maxlength={120} /><InputError message={errors.name} /></div><div class="grid gap-1.5"><Label for="selected-user-username" class="text-xs">Username</Label><Input id="selected-user-username" value={selectedUser.username ?? '—'} readonly /></div><div class="grid gap-1.5"><Label for="selected-user-email" class="text-xs">Email <span class="text-muted-foreground">(opsional)</span></Label><Input id="selected-user-email" name="email" type="email" value={selectedUser.email ?? ''} readonly={selectedUser.uses_google_login} /><InputError message={errors.email} /></div><div class="sm:col-span-2"><Button type="submit" variant="outline" class="min-h-9 text-xs" disabled={processing}>Simpan profil</Button></div>{/snippet}</Form></section>
                <section class="grid gap-4 rounded-lg border border-border/70 p-4"><div><h3 class="text-sm font-semibold">Password</h3><p class="mt-1 text-xs text-muted-foreground">Tetapkan password baru untuk akun ini.</p></div><Form {...AdminUserPasswordController.form(selectedUser.id)} class="grid gap-3 sm:grid-cols-2" resetOnSuccess>{#snippet children({ errors, processing })}<div class="grid gap-1.5"><Label for="selected-user-password" class="text-xs">Password baru</Label><Input id="selected-user-password" name="password" type="password" autocomplete="new-password" required /><InputError message={errors.password} /></div><div class="grid gap-1.5"><Label for="selected-user-password-confirmation" class="text-xs">Konfirmasi password</Label><Input id="selected-user-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" required /></div><div class="sm:col-span-2"><Button type="submit" variant="outline" class="min-h-9 text-xs" disabled={processing}>{processing ? 'Menyimpan…' : 'Ubah password'}</Button></div>{/snippet}</Form></section>
                <section class="grid gap-3 rounded-lg border border-border/70 p-4"><div class="flex flex-wrap items-center justify-between gap-3"><div><h3 class="text-sm font-semibold">Role login</h3><p class="mt-1 text-xs text-muted-foreground">Akses global akun.</p></div><Form {...AdminUserRoleController.form(selectedUser.id)} class="flex gap-2">{#snippet children({ errors, processing })}<select name="system_role" value={selectedUser.system_role} class="h-10 rounded-md border border-input bg-background px-3 text-sm" disabled={processing} required><option value="user">User</option><option value="auditor">Auditor</option><option value="admin">Admin</option></select><Button type="submit" variant="outline" class="min-h-10" disabled={processing}>Simpan</Button><InputError message={errors.system_role} />{/snippet}</Form></div></section>
                <section class="grid gap-3 rounded-lg border border-border/70 p-4">
                    <div><h3 class="text-sm font-semibold">Permission</h3><p class="mt-1 text-xs text-muted-foreground">Izin tambahan di Workspace tempat pengguna menjadi anggota.</p></div>
                    <Form {...AdminUserPermissionController.form(selectedUser.id)} class="flex flex-wrap items-center gap-2">
                        {#snippet children({ errors, processing })}
                            <Label for="selected-user-create-project" class="text-sm">Buat Project</Label>
                            <select id="selected-user-create-project" name="can_create_projects" value={selectedUser.can_create_projects ? '1' : '0'} class="h-10 rounded-md border border-input bg-background px-3 text-sm" disabled={processing}>
                                <option value="0">Tidak diizinkan</option><option value="1">Diizinkan</option>
                            </select>
                            <Button type="submit" variant="outline" class="min-h-10" disabled={processing}>Simpan</Button>
                            <InputError message={errors.can_create_projects} />
                        {/snippet}
                    </Form>
                </section>
                <section class="grid gap-6 border-t border-border/70 pt-5 lg:grid-cols-2"><div><h3 class="text-sm font-semibold">Unit</h3>{#if selectedUser.units.length === 0}<p class="mt-2 text-sm text-muted-foreground">Belum ada Unit.</p>{:else}<div class="mt-3 grid gap-2">{#each selectedUser.units as membership (membership.id)}<div class="flex items-center justify-between gap-2 rounded-md bg-muted/40 px-3 py-2"><span class="truncate text-sm">{membership.unit_name}</span><Form {...UnitMemberController.destroy.form({ workspace: membership.workspace_id, unit: membership.unit_id, membership: membership.id })}>{#snippet children({ processing })}<Button type="submit" variant="ghost" class="min-h-8 px-2 text-xs text-muted-foreground hover:text-destructive" disabled={processing}>Hapus</Button>{/snippet}</Form></div>{/each}</div>{/if}<Form {...unitStoreForm()} class="mt-3 flex gap-2">{#snippet children({ errors, processing })}<select aria-label="Pilih Unit" class="h-10 min-w-0 flex-1 rounded-md border border-input bg-background px-3 text-sm" bind:value={selectedUnitId} disabled={processing || availableUnits.length === 0} required>{#each availableUnits as availableUnit}<option value={availableUnit.id}>{availableUnit.name}</option>{/each}</select><input type="hidden" name="user_id" value={selectedUser.id} /><Button type="submit" variant="outline" class="min-h-10" disabled={processing || availableUnits.length === 0}>Tambah</Button><InputError message={errors.user_id} />{/snippet}</Form></div><div><h3 class="text-sm font-semibold">Project</h3>{#if selectedUser.projects.length === 0}<p class="mt-2 text-sm text-muted-foreground">Belum ada Project.</p>{:else}<div class="mt-3 grid gap-2">{#each selectedUser.projects as membership (membership.id)}<div class="flex items-center justify-between gap-2 rounded-md bg-muted/40 px-3 py-2"><div class="min-w-0"><p class="truncate text-sm">{membership.project_identifier} · {membership.project_name}</p><p class="text-xs text-muted-foreground">{membership.role_label}</p></div><Form {...ProjectMemberController.destroy.form({ workspace: membership.workspace_id, project: membership.project_id, membership: membership.id })}>{#snippet children({ processing })}<Button type="submit" variant="ghost" class="min-h-8 px-2 text-xs text-muted-foreground hover:text-destructive" disabled={processing}>Hapus</Button>{/snippet}</Form></div>{/each}</div>{/if}<Form {...projectStoreForm()} class="mt-3 flex flex-col gap-2 sm:flex-row">{#snippet children({ errors, processing })}<select aria-label="Pilih Project" class="h-10 min-w-0 flex-1 rounded-md border border-input bg-background px-3 text-sm" bind:value={selectedProjectId} disabled={processing || availableProjects.length === 0} required>{#each availableProjects as availableProject}<option value={availableProject.id}>{availableProject.identifier} · {availableProject.name}</option>{/each}</select><select name="role" aria-label="Role Project" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm sm:w-40" disabled={processing} required><option value="contributor">Contributor</option><option value="project_admin">Project Admin</option><option value="commenter">Commenter</option><option value="viewer">Viewer</option></select><input type="hidden" name="user_id" value={selectedUser.id} /><Button type="submit" variant="outline" class="min-h-10" disabled={processing || availableProjects.length === 0}>Tambah</Button><InputError message={errors.user_id} />{/snippet}</Form></div></section>
                <AdminPerformanceAccess user={selectedUser} managers={managers} />
            </div>
        {/if}
    </DialogContent>
</Dialog>

<Dialog open={deleteDialogOpen} onOpenChange={(open) => deleteDialogOpen = open}>
    <DialogContent class="max-w-md">
        {#if selectedUser}
            <DialogTitle>Hapus pengguna?</DialogTitle>
            <DialogDescription>Pengguna <span class="font-medium text-foreground">{selectedUser.name}</span> akan dihapus permanen. Data yang masih dibutuhkan sebagai riwayat dapat mencegah penghapusan.</DialogDescription>
            <div class="mt-5 flex justify-end gap-2">
                <DialogClose class="inline-flex min-h-9 items-center rounded-md border border-border/80 px-3 text-xs font-medium hover:bg-muted">Batal</DialogClose>
                <Form {...AdminUserController.destroy.form(selectedUser.id)}>{#snippet children({ processing, errors })}<Button type="submit" variant="destructive" class="min-h-9 text-xs" disabled={processing}>{processing ? 'Menghapus...' : 'Ya, hapus pengguna'}</Button><InputError message={errors.user} />{/snippet}</Form>
            </div>
        {/if}
    </DialogContent>
</Dialog>
