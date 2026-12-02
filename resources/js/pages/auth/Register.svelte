<script module lang="ts">
    export const layout = {
        title: 'Akses terbatas',
        description: 'Akun dibuat oleh Admin workspace.',
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import { login } from '@/routes';
</script>

<AppHead title="Akses terbatas" />

<div class="grid gap-4 text-center">
    <p class="text-sm text-muted-foreground">Pendaftaran akun dikelola oleh Admin.</p>
    <Link href={login()} class="text-sm font-medium underline underline-offset-4">Kembali ke login</Link>
</div>
