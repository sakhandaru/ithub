<script module lang="ts">
    import { edit } from '@/routes/profile';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Profil & Keamanan',
                href: edit(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Form, page } from '@inertiajs/svelte';
    import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
    import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
    import AppHead from '@/components/AppHead.svelte';
    import DeleteUser from '@/components/DeleteUser.svelte';
    import Heading from '@/components/Heading.svelte';
    import InputError from '@/components/InputError.svelte';
    import TextLink from '@/components/TextLink.svelte';
    import PersonChip from '@/components/PersonChip.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import ManagePasskeys from '@/components/ManagePasskeys.svelte';
    import type { Props as ManagePasskeysProps } from '@/components/ManagePasskeys.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { send } from '@/routes/verification';

    const user = $derived(page.props.auth.user);
    const usesGoogleLogin = $derived(Boolean(page.props.usesGoogleLogin));
    const canAccessSecuritySettings = $derived(Boolean(page.props.canAccessSecuritySettings));
    const canManagePasskeys = $derived(Boolean(page.props.canManagePasskeys));
    const passkeys = $derived(
        (Array.isArray(page.props.passkeys) ? page.props.passkeys : []) as ManagePasskeysProps['passkeys'],
    );
    let { passwordRules }: { passwordRules: string } = $props();
</script>

<AppHead title="Profil & Keamanan" />

<h1 class="sr-only">Profil & Keamanan</h1>

<section class="rounded-lg border border-border/70 bg-card p-4 sm:p-5" aria-label="Profil">
    <Heading
        variant="small"
        title="Profil"
        description="Informasi dasar yang digunakan untuk akun Anda."
    />

    <div class="mt-5 flex items-center gap-3 border-t border-border/70 pt-5">
        <PersonChip user={user} size="size-8" />
        <p class="truncate text-xs text-muted-foreground">{user.email}</p>
    </div>

    <Form
        {...ProfileController.update.form()}
        method="post"
        class="mt-5 grid gap-4 border-t border-border/70 pt-5"
        options={{ preserveScroll: true }}
    >
        {#snippet children({ errors, processing })}
            <input type="hidden" name="_method" value="patch" />
            <div class="grid gap-2">
                <Label for="avatar">Foto profil</Label>
                <Input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="h-9 cursor-pointer text-sm" />
                <p class="text-xs text-muted-foreground">JPG, PNG, atau WebP hingga 2 MB.</p>
                <InputError class="mt-2" message={errors.avatar} />
            </div>

            <div class="grid gap-2">
                <Label for="name">Nama</Label>
                <Input
                    id="name"
                    name="name"
                    class="mt-1 block w-full"
                    value={user.name}
                    required
                    autocomplete="name"
                    placeholder="Nama lengkap"
                />
                <InputError class="mt-2" message={errors.name} />
            </div>

            <div class="grid gap-2">
                <Label for="email">Alamat email</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    class="mt-1 block w-full"
                    value={user.email}
                    readonly={usesGoogleLogin}
                    required
                    autocomplete="username"
                    placeholder="Alamat email"
                />
                {#if usesGoogleLogin}
                    <p class="text-xs text-muted-foreground">Email login dikelola oleh akun Google Anda.</p>
                {/if}
                <InputError class="mt-2" message={errors.email} />
            </div>

            {#if Boolean(page.props.mustVerifyEmail) && !user.email_verified_at}
                <div>
                    <p class="-mt-4 text-sm text-muted-foreground">
                        Alamat email Anda belum diverifikasi.
                        <TextLink href={send()} as="button">
                            Kirim ulang email verifikasi.
                        </TextLink>
                    </p>

                    {#if page.props.status === 'verification-link-sent'}
                        <div class="mt-2 text-sm font-medium text-green-600">
                            Link verifikasi baru sudah dikirim ke alamat email Anda.
                        </div>
                    {/if}
                </div>
            {/if}

            <div class="flex items-center justify-end border-t border-border/70 pt-4">
                <Button
                    type="submit"
                    disabled={processing}
                    data-test="update-profile-button">Simpan perubahan</Button
                >
            </div>
        {/snippet}
    </Form>
</section>

{#if canAccessSecuritySettings}
    {#if usesGoogleLogin}
        <section class="rounded-lg border border-border/70 bg-card p-4 sm:p-5" aria-label="Keamanan akun">
            <Heading
                variant="small"
                title="Keamanan akun"
                description="Akun ini menggunakan Google sebagai metode login."
            />
            <p class="mt-5 border-t border-border/70 pt-4 text-sm text-muted-foreground">
                Password aplikasi tidak diperlukan. Kelola keamanan akun melalui Google.
            </p>
        </section>
    {:else}
        <section class="rounded-lg border border-border/70 bg-card p-4 sm:p-5" aria-label="Kata sandi">
            <Heading
                variant="small"
                title="Kata sandi"
                description="Gunakan kata sandi yang panjang dan unik untuk menjaga akun tetap aman."
            />

            <Form
                {...SecurityController.update.form()}
                class="mt-5 grid gap-4 border-t border-border/70 pt-5"
                options={{ preserveScroll: true }}
                resetOnSuccess
                resetOnError={['password', 'password_confirmation', 'current_password']}
            >
                {#snippet children({ errors, processing })}
                    <div class="grid gap-2">
                        <Label for="current_password">Kata sandi saat ini</Label>
                        <PasswordInput id="current_password" name="current_password" autocomplete="current-password" placeholder="Kata sandi saat ini" />
                        <InputError message={errors.current_password} />
                    </div>

                    <div class="grid gap-2">
                        <Label for="password">Kata sandi baru</Label>
                        <PasswordInput id="password" name="password" autocomplete="new-password" placeholder="Kata sandi baru" passwordrules={passwordRules} />
                        <InputError message={errors.password} />
                    </div>

                    <div class="grid gap-2">
                        <Label for="password_confirmation">Konfirmasi kata sandi</Label>
                        <PasswordInput id="password_confirmation" name="password_confirmation" autocomplete="new-password" placeholder="Konfirmasi kata sandi" passwordrules={passwordRules} />
                        <InputError message={errors.password_confirmation} />
                    </div>

                    <div class="flex items-center justify-end border-t border-border/70 pt-4">
                        <Button type="submit" disabled={processing} data-test="update-password-button">Simpan kata sandi</Button>
                    </div>
                {/snippet}
            </Form>
        </section>
    {/if}

    {#if canManagePasskeys}
        <section class="rounded-lg border border-border/70 bg-card p-4 sm:p-5" aria-label="Passkey">
            <ManagePasskeys {canManagePasskeys} {passkeys} />
        </section>
    {/if}
{:else}
    <section class="rounded-lg border border-border/70 bg-card p-4 sm:p-5" aria-label="Keamanan akun">
        <Heading
            variant="small"
            title="Keamanan akun"
            description="Verifikasi alamat email untuk mengelola keamanan akun."
        />
        <p class="mt-5 border-t border-border/70 pt-4 text-sm text-muted-foreground">
            Gunakan tautan verifikasi pada bagian Profil di atas untuk melanjutkan.
        </p>
    </section>
{/if}

<DeleteUser />
