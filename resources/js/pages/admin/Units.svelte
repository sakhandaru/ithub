<script module lang="ts">
    import AdminManagementRoute from '@/actions/App/Http/Controllers/AdminManagementController';

    export const layout = {
        breadcrumbs: [{ title: 'Administrasi', href: AdminManagementRoute.url('overview') }],
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import { createPaginatedRowModel, createTable, createTableState, rowPaginationFeature, tableFeatures } from '@tanstack/svelte-table';
    import type { ColumnDef } from '@tanstack/svelte-table';
    import Add from 'carbon-icons-svelte/lib/Add.svelte';
    import Archive from 'carbon-icons-svelte/lib/Archive.svelte';
    import ChevronDown from 'carbon-icons-svelte/lib/ChevronDown.svelte';
    import ChevronLeft from 'carbon-icons-svelte/lib/ChevronLeft.svelte';
    import ChevronRight from 'carbon-icons-svelte/lib/ChevronRight.svelte';
    import ChevronUp from 'carbon-icons-svelte/lib/ChevronUp.svelte';
    import Edit from 'carbon-icons-svelte/lib/Edit.svelte';
    import Folder from 'carbon-icons-svelte/lib/Folder.svelte';
    import Group from 'carbon-icons-svelte/lib/Group.svelte';
    import Search from 'carbon-icons-svelte/lib/Search.svelte';
    import User from 'carbon-icons-svelte/lib/User.svelte';
    import AdminManagementController from '@/actions/App/Http/Controllers/AdminManagementController';
    import UnitController from '@/actions/App/Http/Controllers/UnitController';
    import AppHead from '@/components/AppHead.svelte';
    import DataTable from '@/components/DataTable.svelte';
    import InputError from '@/components/InputError.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import PersonChip from '@/components/PersonChip.svelte';
    import { Button } from '@/components/ui/button';
    import { Dialog, DialogClose, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';

    type Unit = {
        id: string;
        workspace_id: string;
        name: string;
        archived_at: string | null;
        memberships_count: number;
        projects_count: number;
        leads: { user: { name: string; avatar: string | null } | null }[];
    };
    type SortKey = 'name' | 'memberships_count' | 'projects_count' | 'archived_at';

    let { units = [], workspaceId = null }: { units: Unit[]; workspaceId: string | null } = $props();
    let search = $state('');
    let sortKey = $state<SortKey>('name');
    let sortDirection = $state<'asc' | 'desc'>('asc');
    let createOpen = $state(false);
    let editingUnit = $state<Unit | null>(null);

    const features = tableFeatures({ rowPaginationFeature, paginatedRowModel: createPaginatedRowModel() });
    const columns = [
        { accessorKey: 'name', header: 'Unit', id: 'name' },
        { id: 'lead', header: 'Lead' },
        { accessorKey: 'memberships_count', header: 'Anggota', id: 'memberships_count' },
        { accessorKey: 'projects_count', header: 'Project', id: 'projects_count' },
        { accessorKey: 'archived_at', header: 'Status', id: 'archived_at' },
        { id: 'actions', header: 'Aksi' },
    ] as ColumnDef<typeof features, Unit>[];
    const headerIcons = { name: Folder, lead: User, memberships_count: Group, projects_count: Folder, archived_at: Archive, actions: Edit };
    const visibleUnits = $derived.by(() => units
        .filter((unit) => unit.name.toLocaleLowerCase('id-ID').includes(search.toLocaleLowerCase('id-ID')))
        .sort((left, right) => {
            const leftValue = sortKey === 'archived_at' ? (left.archived_at ? '1' : '0') : String(left[sortKey]);
            const rightValue = sortKey === 'archived_at' ? (right.archived_at ? '1' : '0') : String(right[sortKey]);
            const result = leftValue.localeCompare(rightValue, undefined, { numeric: true, sensitivity: 'base' });
            return sortDirection === 'asc' ? result : -result;
        }));
    const [pagination, setPagination] = createTableState({ pageIndex: 0, pageSize: 10 });
    const table = createTable({
        features,
        get columns() { return columns; },
        get data() { return visibleUnits; },
        state: { get pagination() { return pagination(); } },
        onPaginationChange: setPagination,
        getRowId: (unit) => unit.id,
    });

    function sortColumn(key: SortKey): void {
        if (sortKey === key) {
            sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            sortKey = key;
            sortDirection = 'asc';
        }
    }
</script>

<AppHead title="Unit" />

<div class="flex min-w-0 flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader breadcrumbs={[{ label: 'Administrasi', href: AdminManagementController.url('overview') }, { label: 'Unit', icon: 'folder', count: units.length }]}>
        {#snippet actions()}
            <label class="relative h-7 w-52 sm:w-60">
                <span class="sr-only">Cari Unit</span>
                <Search class="pointer-events-none absolute left-2.5 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                <input bind:value={search} oninput={() => table.setPageIndex(0)} type="search" placeholder="Cari Unit..." class="h-7 w-full rounded-md border border-border/80 bg-background pl-8 pr-3 text-xs outline-none transition-colors placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20" />
            </label>
            {#if workspaceId}<Button variant="outline" class="h-7 gap-1.5 border-border/80 bg-background px-2.5 text-xs text-muted-foreground" onclick={() => createOpen = true}><Add class="size-3.5" aria-hidden="true" />Tambah Unit</Button>{/if}
        {/snippet}
    </PageHeader>

    <section class="overflow-hidden rounded-lg border border-border/70 bg-card" aria-label="Daftar Unit">
        {#if visibleUnits.length === 0}
            <div class="flex min-h-48 flex-col items-center justify-center px-6 py-12 text-center">
                <Folder class="size-6 text-muted-foreground" aria-hidden="true" />
                <p class="mt-3 text-sm font-medium">{units.length ? 'Unit tidak ditemukan' : 'Belum ada Unit'}</p>
                {#if search}<button type="button" class="mt-3 text-sm font-medium text-primary hover:underline" onclick={() => search = ''}>Reset pencarian</button>{/if}
            </div>
        {:else}
            <DataTable {table} caption="Daftar Unit" {headerIcons} wrapperClass="overflow-hidden" tableClass="w-full min-w-[42rem] border-collapse text-left text-xs" headerClass="border-b border-border/70 bg-muted/25 px-3 py-2.5 text-xs font-medium text-muted-foreground first:border-l-0 border-l border-border/60">
                {#snippet headerActions(columnId)}
                    {#if ['name', 'memberships_count', 'projects_count', 'archived_at'].includes(columnId)}
                        <button type="button" class="inline-flex size-5 items-center justify-center rounded-sm text-muted-foreground hover:bg-muted hover:text-foreground" aria-label={`Urutkan ${columnId}`} onclick={(event) => { event.stopPropagation(); sortColumn(columnId as SortKey); }}>
                            {#if sortKey === columnId && sortDirection === 'desc'}<ChevronDown class="size-3" aria-hidden="true" />{:else}<ChevronUp class="size-3" aria-hidden="true" />{/if}
                        </button>
                    {/if}
                {/snippet}
                {#snippet children(row)}
                    {@const unit = row.original}
                    <tr class="border-b border-border/60 transition-colors last:border-b-0 hover:bg-muted/25">
                        <td class="px-3 py-2.5 text-sm font-medium">{unit.name}</td>
                        <td class="border-l border-border/60 px-3 py-2.5"><div class="flex flex-wrap gap-1">{#each unit.leads.slice(0, 2) as lead}{#if lead.user}<PersonChip user={lead.user} size="size-4" class="max-w-36" />{/if}{:else}<span class="text-muted-foreground">—</span>{/each}{#if unit.leads.length > 2}<span class="self-center text-xs text-muted-foreground">+{unit.leads.length - 2}</span>{/if}</div></td>
                        <td class="border-l border-border/60 px-3 py-2.5">{unit.memberships_count}</td>
                        <td class="border-l border-border/60 px-3 py-2.5">{unit.projects_count}</td>
                        <td class="border-l border-border/60 px-3 py-2.5"><span class={unit.archived_at ? 'text-muted-foreground' : 'text-emerald-600 dark:text-emerald-400'}>{unit.archived_at ? 'Diarsipkan' : 'Aktif'}</span></td>
                        <td class="border-l border-border/60 px-3 py-2.5"><Button variant="outline" size="sm" class="h-7 px-2 text-xs" onclick={() => editingUnit = unit}><Edit class="size-3.5" aria-hidden="true" />Ubah nama</Button></td>
                    </tr>
                {/snippet}
                {#snippet footer()}
                    {@const page = pagination()}
                    <div class="flex flex-col gap-2 border-t border-border/70 px-3 py-2 text-[11px] text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                        <span>Menampilkan {page.pageIndex * page.pageSize + 1}–{Math.min((page.pageIndex + 1) * page.pageSize, visibleUnits.length)} dari {visibleUnits.length} Unit</span>
                        <div class="flex items-center gap-2">
                            <Select value={String(page.pageSize)} onValueChange={(value) => table.setPageSize(Number(value))}><SelectTrigger class="h-8 min-w-[118px] px-2 text-xs" aria-label="Unit per halaman">{page.pageSize} / halaman</SelectTrigger><SelectContent><SelectItem value="10">10 / halaman</SelectItem><SelectItem value="25">25 / halaman</SelectItem><SelectItem value="50">50 / halaman</SelectItem></SelectContent></Select>
                            <span class="whitespace-nowrap">{page.pageIndex + 1} / {table.getPageCount()}</span>
                            <button type="button" class="inline-flex size-8 items-center justify-center rounded-md border border-border/80 hover:bg-muted disabled:pointer-events-none disabled:opacity-40" aria-label="Halaman sebelumnya" disabled={!table.getCanPreviousPage()} onclick={() => table.previousPage()}><ChevronLeft class="size-4" aria-hidden="true" /></button>
                            <button type="button" class="inline-flex size-8 items-center justify-center rounded-md border border-border/80 hover:bg-muted disabled:pointer-events-none disabled:opacity-40" aria-label="Halaman berikutnya" disabled={!table.getCanNextPage()} onclick={() => table.nextPage()}><ChevronRight class="size-4" aria-hidden="true" /></button>
                        </div>
                    </div>
                {/snippet}
            </DataTable>
        {/if}
    </section>
</div>

<Dialog bind:open={createOpen}>
    <DialogContent class="max-w-md gap-0 p-0">
        <div class="border-b border-border/70 px-5 py-4"><DialogTitle>Tambah Unit</DialogTitle><DialogDescription class="mt-1 text-sm text-muted-foreground">Buat ruang kerja organisasi baru.</DialogDescription></div>
        {#if workspaceId}<Form {...UnitController.store.form(workspaceId)} class="grid gap-4 p-5" resetOnSuccess onSuccess={() => createOpen = false}>{#snippet children({ errors, processing })}<div class="grid gap-1.5"><Label for="new-unit-name">Nama Unit</Label><Input id="new-unit-name" name="name" placeholder="Misalnya Service Desk" required maxlength={80} /><InputError message={errors.name} /></div><div class="flex justify-end gap-2"><DialogClose class="inline-flex h-9 items-center rounded-md px-3 text-sm hover:bg-muted">Batal</DialogClose><Button type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Tambah Unit'}</Button></div>{/snippet}</Form>{/if}
    </DialogContent>
</Dialog>

<Dialog open={editingUnit !== null} onOpenChange={(open) => { if (!open) editingUnit = null; }}>
    <DialogContent class="max-w-md gap-0 p-0">
        {#if editingUnit}
            {@const unit = editingUnit}
            <div class="border-b border-border/70 px-5 py-4"><DialogTitle>Ubah nama Unit</DialogTitle><DialogDescription class="mt-1 text-sm text-muted-foreground">{unit.name}</DialogDescription></div>
            <Form {...UnitController.update.form({ workspace: unit.workspace_id, unit: unit.id })} class="grid gap-4 p-5" onSuccess={() => editingUnit = null}>{#snippet children({ errors, processing })}<div class="grid gap-1.5"><Label for="edit-unit-name">Nama Unit</Label><Input id="edit-unit-name" name="name" value={unit.name} required maxlength={80} /><InputError message={errors.name} /></div><div class="flex justify-end gap-2"><DialogClose class="inline-flex h-9 items-center rounded-md px-3 text-sm hover:bg-muted">Batal</DialogClose><Button type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan'}</Button></div>{/snippet}</Form>
        {/if}
    </DialogContent>
</Dialog>
