<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import { usePasskeyRegister } from '@laravel/passkeys/svelte';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { store as confirmPassword } from '@/routes/password/confirm';

    let {
        onSuccess,
    }: {
        onSuccess?: () => void;
    } = $props();

    const getDefaultPasskeyName = () => {
        const ua = navigator.userAgent;

        const browser = [
            { pattern: /Edg|Edge/, name: 'Edge' },
            { pattern: /OPR|Opera|OPiOS/, name: 'Opera' },
            { pattern: /Firefox|FxiOS/, name: 'Firefox' },
            { pattern: /Chrome|CriOS/, name: 'Chrome' },
            { pattern: /Safari/, name: 'Safari' },
        ].find(({ pattern }) => pattern.test(ua))?.name;

        const os = [
            { pattern: /iPhone/, name: 'iPhone' },
            { pattern: /iPad|Macintosh(?=.*Mobile)/, name: 'iPad' },
            { pattern: /Android/, name: 'Android' },
            { pattern: /Mac/, name: 'Mac' },
            { pattern: /Windows/, name: 'Windows' },
        ].find(({ pattern }) => pattern.test(ua))?.name;

        return [browser, os].filter(Boolean).join(' on ') || '';
    };

    let name = $state(getDefaultPasskeyName());
    let showForm = $state(false);
    const confirmationForm = useForm({ password: '' });
    const passkeyRegister = usePasskeyRegister({
        onSuccess: () => {
            name = '';
            showForm = false;
            onSuccess?.();
        },
    });

    const handleSubmit = (event: SubmitEvent) => {
        event.preventDefault();

        const form = event.currentTarget;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        confirmationForm.password = String(new FormData(form).get('password') ?? '');

        if (!name.trim()) {
            return;
        }

        confirmationForm.post(confirmPassword.url(), {
            preserveScroll: true,
            onSuccess: async () => {
                confirmationForm.reset('password');
                await passkeyRegister.register(name.trim());
            },
            onError: () => confirmationForm.reset('password'),
        });
    };

    const handleCancel = () => {
        showForm = false;
        name = '';
        confirmationForm.reset('password');
    };
</script>

{#if !passkeyRegister.isSupported}
    <div class="text-sm text-muted-foreground">
        Browser ini belum mendukung passkey.
    </div>
{:else if !showForm}
    <Button variant="outline" onclick={() => (showForm = true)}>
        Tambah passkey
    </Button>
{:else}
    <form
        onsubmit={handleSubmit}
        class="space-y-4 rounded-lg border border-border bg-muted/50 p-4"
    >
        <div class="grid gap-2">
            <Label for="passkey-name">Nama passkey</Label>
            <Input
                id="passkey-name"
                type="text"
                bind:value={name}
                placeholder="e.g., MacBook Pro, iPhone"
                class="mt-1 block w-full border-foreground/20"
                autofocus
            />
            <p class="text-xs text-muted-foreground">
                Gunakan nama yang mudah dikenali untuk perangkat ini.
            </p>
        </div>

        <div class="grid gap-2">
            <Label for="passkey-confirm-password">Kata sandi saat ini</Label>
            <PasswordInput
                id="passkey-confirm-password"
                name="password"
                bind:value={confirmationForm.password}
                autocomplete="current-password"
                required
            />
            <p class="text-xs text-muted-foreground">Konfirmasi diperlukan sebelum passkey dapat didaftarkan.</p>
            <InputError message={confirmationForm.errors.password} />
        </div>

        {#if passkeyRegister.error}
            <InputError message={passkeyRegister.error} />
        {/if}

        <div class="flex gap-2">
            <Button
                type="submit"
                disabled={confirmationForm.processing || passkeyRegister.isLoading || !name.trim()}
            >
                {confirmationForm.processing
                    ? 'Memeriksa kata sandi...'
                    : passkeyRegister.isLoading
                    ? 'Mendaftarkan...'
                    : 'Daftarkan passkey'}
            </Button>
            <Button type="button" variant="ghost" onclick={handleCancel}>
                Batal
            </Button>
        </div>
    </form>
{/if}
