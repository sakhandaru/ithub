<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import AdminManagerRelationshipController from '@/actions/App/Http/Controllers/AdminManagerRelationshipController';
    import CapacityProfileController from '@/actions/App/Http/Controllers/CapacityProfileController';
    import PersonSelect from '@/components/PersonSelect.svelte';
    import { Button } from '@/components/ui/button';

    type Manager = { id: number; name: string; email: string | null };
    type User = { id: number; manager: Manager | null; capacity: { week_start: string; points: number; reason: string | null } | null };
    let { user, managers }: { user: User; managers: Manager[] } = $props();
</script>

<section class="grid gap-5 rounded-lg border border-border/70 bg-card p-4 lg:grid-cols-2" aria-label="Performance Workspace access">
    <div><h4 class="text-sm font-semibold">People Manager</h4><p class="mt-1 text-xs text-muted-foreground">Satu manager aktif per user, dengan riwayat perubahan.</p><Form {...AdminManagerRelationshipController.update.form(user.id)} class="mt-3 grid gap-2 sm:grid-cols-[minmax(0,1fr)_10rem_auto] sm:items-end"><label class="grid gap-1 text-xs font-medium">Manager<PersonSelect members={managers.filter((manager) => manager.id !== user.id)} name="manager_id" value={user.manager ? String(user.manager.id) : ''} emptyOption={{ value: '', label: 'Belum ditentukan' }} placeholder="Belum ditentukan" class="h-9 text-sm" /></label><label class="grid gap-1 text-xs font-medium">Mulai<input name="starts_at" type="date" value={new Date().toISOString().slice(0, 10)} class="h-9 rounded-md border border-input bg-background px-2 text-sm" required /></label><Button type="submit" variant="outline" class="min-h-9">Simpan</Button></Form></div>
    <div><h4 class="text-sm font-semibold">Kapasitas mingguan</h4><p class="mt-1 text-xs text-muted-foreground">Default 20 poin, dapat disesuaikan karena konteks kapasitas.</p><Form {...CapacityProfileController.update.form(user.id)} class="mt-3 grid gap-2 sm:grid-cols-[10rem_minmax(0,1fr)_auto] sm:items-end"><input type="hidden" name="week_start" value={user.capacity?.week_start ?? new Date().toISOString().slice(0, 10)} /><label class="grid gap-1 text-xs font-medium">Poin<input name="points" type="number" min="0" max="100" value={user.capacity?.points ?? 20} class="h-9 rounded-md border border-input bg-background px-2 text-sm" required /></label><label class="grid gap-1 text-xs font-medium">Catatan<input name="reason" value={user.capacity?.reason ?? ''} class="h-9 rounded-md border border-input bg-background px-2 text-sm" placeholder="Opsional" /></label><Button type="submit" variant="outline" class="min-h-9">Simpan</Button></Form></div>
</section>
