<script module lang="ts">
    export const layout = {
        title: 'Buat akun',
        description: 'Daftar untuk meminta akses ke aplikasi.',
    };
</script>

<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { login } from '@/routes';
    import { store } from '@/routes/register';

    let { passwordRules }: { passwordRules: string } = $props();
</script>

<AppHead title="Buat akun" />

<Form {...store.form()} resetOnSuccess class="grid gap-5">
    {#snippet children({ errors, processing })}
        <div class="grid gap-2">
            <Label for="name">Nama</Label>
            <Input id="name" name="name" required autocomplete="name" placeholder="Nama lengkap" />
            <InputError message={errors.name} />
        </div>
        <div class="grid gap-2">
            <Label for="username">Username</Label>
            <Input id="username" name="username" required autocomplete="username" placeholder="username" />
            <InputError message={errors.username} />
        </div>
        <div class="grid gap-2">
            <Label for="email">Email <span class="text-muted-foreground">(opsional)</span></Label>
            <Input id="email" name="email" type="email" autocomplete="email" placeholder="nama@contoh.com" />
            <InputError message={errors.email} />
        </div>
        <div class="grid gap-2">
            <Label for="password">Password</Label>
            <PasswordInput id="password" name="password" required autocomplete="new-password" />
            <p class="text-xs text-muted-foreground">{passwordRules}</p>
            <InputError message={errors.password} />
        </div>
        <div class="grid gap-2">
            <Label for="password_confirmation">Ulangi password</Label>
            <PasswordInput id="password_confirmation" name="password_confirmation" required autocomplete="new-password" />
            <InputError message={errors.password_confirmation} />
        </div>
        <Button type="submit" class="w-full" disabled={processing}>Daftar</Button>
        <p class="text-center text-sm text-muted-foreground">Akun akan aktif setelah disetujui Admin.</p>
        <Link href={login()} class="text-center text-sm font-medium underline underline-offset-4">Kembali ke login</Link>
    {/snippet}
</Form>
