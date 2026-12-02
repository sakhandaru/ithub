<script module lang="ts">
    export const layout = {
        breadcrumbs: [{ title: 'Setelan Unit' }],
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import { createTable, tableFeatures } from '@tanstack/svelte-table';
    import type { ColumnDef } from '@tanstack/svelte-table';
    import ArrowUpRight from 'carbon-icons-svelte/lib/ArrowUpRight.svelte';
    import ArrowRight from 'carbon-icons-svelte/lib/ArrowRight.svelte';
    import Email from 'carbon-icons-svelte/lib/Email.svelte';
    import TrashCan from 'carbon-icons-svelte/lib/TrashCan.svelte';
    import UserMultiple from 'carbon-icons-svelte/lib/UserMultiple.svelte';
    import UserRole from 'carbon-icons-svelte/lib/UserRole.svelte';
    import AppHead from '@/components/AppHead.svelte';
    import DataTable from '@/components/DataTable.svelte';
    import InputError from '@/components/InputError.svelte';
    import Label from '@/components/ui/label/Label.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import PersonChip from '@/components/PersonChip.svelte';
    import PersonSelect from '@/components/PersonSelect.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import UnitController from '@/actions/App/Http/Controllers/UnitController';
    import UnitMemberController from '@/actions/App/Http/Controllers/UnitMemberController';
    import UnitLeadController from '@/actions/App/Http/Controllers/UnitLeadController';
    import { dashboard as unitDashboard } from '@/routes/units';
    import { show as memberPerformance } from '@/routes/performance/members';
    import { toUrl } from '@/lib/utils';

    type Unit = {
        id: string;
        name: string;
        workspace_id: string;
        projects_count: number;
        description: string | null;
        archived_at: string | null;
        default_assignee_id: number | null;
        default_assignee: Person | null;
        default_status: string | null;
        default_priority: string | null;
        default_view: string | null;
    };
    type Person = { id: number; name: string; email: string; avatar?: string | null };
    type Member = { id: string; user: Person };
    type Lead = { id: string; user: Person | null };

    let { unit, members, leads = [], availableMembers = [], canManage }: { unit: Unit; members: Member[]; leads?: Lead[]; availableMembers?: Person[]; canManage: boolean } = $props();

    const availableLeadMembers = $derived(members.filter((member) => !leads.some((lead) => lead.user?.id === member.user.id)).map((member) => member.user));
    const memberTableFeatures = tableFeatures({});
    const memberTableColumns: ColumnDef<typeof memberTableFeatures, Member>[] = [
        { accessorFn: (member) => member.user.name, id: 'member', header: 'Anggota' },
        { accessorFn: (member) => member.user.email, id: 'email', header: 'Email' },
        { id: 'role', header: 'Peran' },
        { id: 'actions', header: 'Aksi' },
    ];
    const memberHeaderIcons = { member: UserMultiple, email: Email, role: UserRole, actions: ArrowUpRight };
    const memberTable = createTable({
        features: memberTableFeatures,
        columns: memberTableColumns,
        get data() { return members; },
        getRowId: (member) => member.id,
    });

    function isUnitLead(member: Member): boolean {
        return leads.some((lead) => lead.user?.id === member.user.id);
    }

    function confirmArchive(): boolean {
        return window.confirm(`Arsipkan Unit ${unit.name}? Project dan Task tidak akan dihapus.`);
    }
</script>

<AppHead title={`Setelan · ${unit.name}`} />

<div class="mx-auto flex min-w-0 w-full max-w-7xl flex-col gap-6 px-4 py-5 sm:px-6 lg:gap-8 lg:px-8">
    <PageHeader breadcrumbs={[{ label: unit.name, href: toUrl(unitDashboard(unit.id)) }, { label: 'Setelan Unit' }]}>
        {#snippet actions()}
            <Button variant="outline" class="h-8 shrink-0 px-3 text-xs" asChild>
                {#snippet children(props)}<a href={toUrl(unitDashboard(unit.id))} {...props}>Lihat Unit</a>{/snippet}
            </Button>
        {/snippet}
    </PageHeader>

    <main class="min-w-0 space-y-0">
            <section id="identitas" class="scroll-mt-5 border-b border-border/70 py-7 first:pt-0" aria-labelledby="identitas-title">
                <div class="flex flex-col gap-1">
                    <h2 id="identitas-title" class="text-base font-semibold">Umum</h2>
                    <p class="text-sm text-muted-foreground">Identitas, tampilan, dan default pekerjaan untuk Unit ini.</p>
                </div>

                {#if canManage}
                    <Form {...UnitController.update.form({ workspace: unit.workspace_id, unit: unit.id })} class="grid gap-5">
                        {#snippet children({ errors, processing, wasSuccessful })}
                            <div class="grid gap-4">
                                <div class="grid gap-1.5">
                                    <Label for="unit-name">Nama Unit</Label>
                                    <Input id="unit-name" name="name" value={unit.name} required maxlength={80} class="h-9" />
                                    <InputError message={errors.name} />
                                </div>
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="unit-description">Deskripsi singkat</Label>
                                <textarea id="unit-description" name="description" rows={3} maxlength={500} class="rounded-md border border-input bg-background px-3 py-2 text-sm outline-none placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring" placeholder="Jelaskan fokus atau ruang kerja Unit ini.">{unit.description ?? ''}</textarea>
                                <InputError message={errors.description} />
                            </div>
                            <div class="border-t border-border/70 pt-5">
                                <h3 class="text-sm font-semibold">Default Unit</h3>
                                <p class="mt-1 text-xs text-muted-foreground">Nilai ini digunakan sebagai pilihan awal saat membuat pekerjaan baru.</p>
                                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                    <div class="grid gap-1.5">
                                        <Label for="default-assignee">PIC default</Label>
                                        <PersonSelect id="default-assignee" members={members.map((member) => member.user)} name="default_assignee_id" value={unit.default_assignee_id ? String(unit.default_assignee_id) : ''} emptyOption={{ value: '', label: 'Tidak ada PIC' }} placeholder="Pilih PIC" />
                                        <InputError message={errors.default_assignee_id} />
                                    </div>
                                    <div class="grid gap-1.5">
                                        <Label for="default-status">Status Task default</Label>
                                        <select id="default-status" name="default_status" value={unit.default_status ?? ''} class="h-9 rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"><option value="">Gunakan default sistem</option><option value="backlog">Backlog</option><option value="in_progress">In Progress</option><option value="review">Review</option><option value="done">Done</option><option value="blocked">Blocked</option><option value="canceled">Canceled</option></select>
                                        <InputError message={errors.default_status} />
                                    </div>
                                    <div class="grid gap-1.5">
                                        <Label for="default-priority">Prioritas default</Label>
                                        <select id="default-priority" name="default_priority" value={unit.default_priority ?? ''} class="h-9 rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"><option value="">Tanpa prioritas</option><option value="urgent">Urgent</option><option value="high">High</option><option value="medium">Medium</option><option value="low">Low</option></select>
                                        <InputError message={errors.default_priority} />
                                    </div>
                                    <div class="grid gap-1.5">
                                        <Label for="default-view">Tampilan default</Label>
                                        <select id="default-view" name="default_view" value={unit.default_view ?? ''} class="h-9 rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"><option value="">Gunakan tampilan terakhir</option><option value="list">List</option><option value="board">Board</option><option value="calendar">Calendar</option><option value="gantt">Gantt</option></select>
                                        <InputError message={errors.default_view} />
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center justify-end gap-3 border-t border-border/70 pt-4">
                                {#if wasSuccessful}<span class="text-xs text-muted-foreground">Tersimpan</span>{/if}
                                <Button type="submit" class="h-9 px-3 text-xs" disabled={processing}>{processing ? 'Menyimpan...' : 'Simpan perubahan'}</Button>
                            </div>
                        {/snippet}
                    </Form>
                {:else}
                    <div class="mt-5 flex items-center justify-between gap-4 rounded-md bg-muted/40 px-3 py-2.5">
                        <span class="text-sm">{unit.name}</span>
                        <span class="text-xs text-muted-foreground">Hanya lihat</span>
                    </div>
                {/if}
            </section>

            <section id="anggota" class="scroll-mt-5 border-b border-border/70 py-7" aria-labelledby="anggota-title">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="anggota-title" class="text-sm font-semibold">Anggota</h2>
                        <p class="mt-1 text-sm text-muted-foreground">Orang yang dapat bekerja dalam konteks Unit ini.</p>
                    </div>
                    <span class="shrink-0 text-sm tabular-nums text-muted-foreground">{members.length}</span>
                </div>

                <div class="mt-5">
                    {#if canManage && availableMembers.length > 0}
                        <Form {...UnitMemberController.store.form({ workspace: unit.workspace_id, unit: unit.id })} class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-end">
                            {#snippet children({ errors, processing })}
                                <div class="min-w-0 flex-1">
                                    <Label for="unit-member">Tambah anggota</Label>
                                    <PersonSelect id="unit-member" members={availableMembers} name="user_id" emptyOption={{ value: '', label: 'Pilih anggota' }} placeholder="Pilih anggota" class="mt-1.5 h-9" />
                                    <InputError message={errors.user_id} />
                                </div>
                                <Button type="submit" class="h-9 shrink-0 px-3 text-xs" disabled={processing}>Tambah anggota</Button>
                            {/snippet}
                        </Form>
                    {/if}
                    <DataTable
                        table={memberTable}
                        caption="Daftar anggota Unit"
                        headerIcons={memberHeaderIcons}
                        wrapperClass="overflow-hidden rounded-lg border border-border/70 bg-card"
                        tableClass="w-full min-w-[52rem] table-fixed border-collapse text-left text-xs"
                        headerClass="border-b border-border/70 bg-muted/25 px-3 py-2 text-xs font-medium text-muted-foreground first:border-l-0 border-l border-border/60"
                    >
                        {#snippet empty()}
                            <div class="px-4 py-10 text-center text-sm text-muted-foreground">Belum ada anggota di Unit ini.</div>
                        {/snippet}
                        {#snippet children(row)}
                            {@const member = row.original}
                            <tr class="group border-b border-border/60 transition-colors last:border-b-0 hover:bg-muted/25">
                                <td class="w-[24%] px-3 py-2">
                                    <PersonChip user={member.user} size="size-5" class="max-w-44" />
                                </td>
                                <td class="w-[29%] border-l border-border/60 px-3 py-2">
                                    <span class="block truncate text-muted-foreground">{member.user.email}</span>
                                </td>
                                <td class="w-[18%] border-l border-border/60 px-3 py-2">
                                    {#if isUnitLead(member)}
                                        <span class="text-sm">Unit Lead</span>
                                    {:else}
                                        <span class="text-muted-foreground">Anggota</span>
                                    {/if}
                                </td>
                                <td class="w-[29%] border-l border-border/60 px-3 py-2 text-right">
                                    <div class="flex items-center justify-end gap-2 whitespace-nowrap">
                                        <a href={toUrl(memberPerformance(member.user.id))} class="inline-flex items-center gap-1.5 font-medium hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">Buka profil <ArrowRight class="size-3.5" aria-hidden="true" /></a>
                                        {#if canManage}<Form {...UnitMemberController.destroy.form({ workspace: unit.workspace_id, unit: unit.id, membership: member.id })}><Button type="submit" variant="ghost" size="icon" class="size-8 text-muted-foreground hover:text-destructive" aria-label={`Hapus ${member.user.name} dari Unit`} onclick={(event) => { if (!window.confirm(`Hapus ${member.user.name} dari Unit?`)) event.preventDefault(); }}><TrashCan class="size-3.5" aria-hidden="true" /></Button></Form>{/if}
                                    </div>
                                </td>
                            </tr>
                        {/snippet}
                        {#snippet footer()}
                            <div class="border-t border-border/70 px-3 py-2 text-[11px] text-muted-foreground">Menampilkan {members.length === 0 ? 0 : 1}–{members.length} dari {members.length} anggota Unit · {leads.length} Unit Lead</div>
                        {/snippet}
                    </DataTable>
                </div>
            </section>

            <section id="lead" class="scroll-mt-5 border-b border-border/70 py-7" aria-labelledby="lead-title">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="lead-title" class="text-sm font-semibold">Unit Lead</h2>
                        <p class="mt-1 text-sm text-muted-foreground">Orang yang membantu membaca workload dan mengoordinasikan dukungan.</p>
                    </div>
                    <span class="shrink-0 text-sm tabular-nums text-muted-foreground">{leads.length}</span>
                </div>

                {#if canManage && availableLeadMembers.length > 0}
                    <Form {...UnitLeadController.store.form({ workspace: unit.workspace_id, unit: unit.id })} class="mt-5 flex flex-col gap-2 sm:flex-row sm:items-end">
                        <div class="min-w-0 flex-1">
                            <label for="unit-lead" class="mb-1.5 block text-xs font-medium">Tambahkan Unit Lead</label>
                            <PersonSelect id="unit-lead" members={availableLeadMembers} name="user_id" emptyOption={{ value: '', label: 'Pilih anggota' }} placeholder="Pilih anggota" class="h-9 text-sm" />
                        </div>
                        <Button type="submit" class="h-9 shrink-0 px-3 text-xs">Tambahkan</Button>
                    </Form>
                {/if}

                {#if leads.length > 0}
                    <div class="mt-5 divide-y divide-border/70 border-y border-border/70">
                        {#each leads as lead (lead.id)}
                            <div class="flex min-w-0 items-center justify-between gap-4 px-3 py-2.5">
                                <div class="min-w-0">
                                    <PersonChip user={lead.user} size="size-5" />
                                    {#if lead.user}<p class="mt-1 truncate text-xs text-muted-foreground">{lead.user.email}</p>{/if}
                                </div>
                                {#if canManage}
                                    <Form {...UnitLeadController.destroy.form({ workspace: unit.workspace_id, unit: unit.id, lead: lead.id })}>
                                        <Button type="submit" variant="ghost" size="sm" class="text-xs text-muted-foreground hover:text-destructive">Hapus</Button>
                                    </Form>
                                {/if}
                            </div>
                        {/each}
                    </div>
                {:else}
                    <div class="mt-5 rounded-md border border-dashed border-border/70 px-4 py-8 text-center text-sm text-muted-foreground">Belum ada Unit Lead.</div>
                {/if}
            </section>

            {#if canManage}
                <section id="danger-zone" class="scroll-mt-5 border-b border-destructive/30 py-7" aria-labelledby="danger-zone-title">
                    <h2 id="danger-zone-title" class="text-sm font-semibold text-destructive">Danger Zone</h2>
                    <p class="mt-1 text-sm text-muted-foreground">Arsipkan Unit jika sudah tidak digunakan. Data dan Project tidak dihapus.</p>
                    <Form {...UnitController.archive.form({ workspace: unit.workspace_id, unit: unit.id })} class="mt-4">
                        <Button type="submit" variant="outline" class="border-destructive/40 text-destructive hover:bg-destructive/10" onclick={(event) => { if (!confirmArchive()) event.preventDefault(); }}>Arsipkan Unit</Button>
                    </Form>
                </section>
            {/if}
    </main>
</div>
