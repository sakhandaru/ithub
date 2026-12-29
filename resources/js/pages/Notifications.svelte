<script module lang="ts">
    import { index } from '@/routes/notifications';

    export const layout = { breadcrumbs: [{ title: 'Inbox', href: index() }] };
</script>

<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import { Badge } from '@/components/ui/badge';
    import { toUrl } from '@/lib/utils';
    import { formatDate } from '@/lib/format-date';
    import NotificationController from '@/actions/App/Http/Controllers/NotificationController';
    import { index as notificationsIndex } from '@/routes/notifications';

    type Item = { id: string; kind?: string; title: string; message: string; url: string; read_at: string | null; created_at: string | null };

    let { notifications, unread, unreadCount }: { notifications: Item[]; unread: boolean; unreadCount: number } = $props();
    const workspaceTimezone = $derived(page.props.workspaceContext?.active?.timezone);
    const notificationKinds: Record<string, string> = {
        assignment: 'Penugasan',
        comment: 'Komentar',
        deadline: 'Tenggat',
        mention: 'Mention',
        status: 'Perubahan status',
        blocker: 'Hambatan',
        blocker_resolved: 'Hambatan selesai',
    };
</script>

<AppHead title="Inbox" />
<div class="mx-auto flex w-full max-w-5xl flex-col gap-6 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader
        title="Inbox"
        description={unreadCount > 0
            ? `${unreadCount} notifikasi belum dibaca.`
            : 'Semua kabar tentang pekerjaan dan kolaborasi Anda ada di sini.'}
    >
        {#snippet actions()}
            {#if unreadCount > 0}
                <Link href={toUrl(NotificationController.readAll())} method="post" as="button" class="inline-flex min-h-10 items-center rounded-md border px-3 text-sm hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring">
                    Tandai semua dibaca
                </Link>
            {/if}
        {/snippet}
    </PageHeader>

    <div class="grid gap-5 md:grid-cols-[12rem_minmax(0,1fr)] md:gap-8">
        <nav class="flex gap-2 overflow-x-auto md:flex-col md:gap-1" aria-label="Filter inbox">
            <Link href={toUrl(notificationsIndex())} aria-current={!unread ? 'page' : undefined} class="flex min-h-11 shrink-0 items-center justify-between gap-4 rounded-md px-3 text-sm hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring {!unread ? 'bg-muted font-medium text-foreground' : 'text-muted-foreground'}">
                <span>Semua</span>
            </Link>
            <Link href={toUrl(notificationsIndex({ query: { unread: 1 } }))} aria-current={unread ? 'page' : undefined} class="flex min-h-11 shrink-0 items-center justify-between gap-4 rounded-md px-3 text-sm hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring {unread ? 'bg-muted font-medium text-foreground' : 'text-muted-foreground'}">
                <span>Belum dibaca</span>
                {#if unreadCount > 0}<Badge variant="secondary">{unreadCount}</Badge>{/if}
            </Link>
        </nav>

        <section class="min-w-0" aria-label={unread ? 'Notifikasi belum dibaca' : 'Semua notifikasi'}>
            <div class="mb-3 flex min-h-11 items-center justify-between border-b border-border px-1 pb-3">
                <h2 class="text-sm font-semibold">{unread ? 'Belum dibaca' : 'Terbaru'}</h2>
                <span class="text-xs text-muted-foreground">Menampilkan maksimal 50</span>
            </div>

            {#if notifications.length === 0}
                <div class="rounded-lg border border-dashed px-5 py-12 text-center">
                    <h3 class="text-sm font-medium">{unread ? 'Inbox bersih' : 'Belum ada notifikasi'}</h3>
                    <p class="mt-1 text-sm text-muted-foreground">{unread ? 'Semua notifikasi sudah Anda baca.' : 'Notifikasi tentang pekerjaan Anda akan muncul di sini.'}</p>
                </div>
            {:else}
                <div class="divide-y divide-border rounded-lg border bg-card">
                    {#each notifications as notification (notification.id)}
                        <article class="group flex min-w-0 gap-3 px-3 py-4 sm:gap-4 sm:px-4 {!notification.read_at ? 'bg-muted/25' : ''}">
                            <span class="mt-2 size-2 shrink-0 rounded-full {!notification.read_at ? 'bg-primary' : 'bg-transparent'}" aria-label={!notification.read_at ? 'Belum dibaca' : undefined}></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    {#if notification.kind}
                                        <Badge variant="outline" class="font-normal">{notificationKinds[notification.kind] ?? 'Pembaruan'}</Badge>
                                    {/if}
                                    <time class="text-xs text-muted-foreground">{formatDate(notification.created_at, workspaceTimezone)}</time>
                                </div>
                                <Link href={notification.url} class="mt-2 block rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                    <h3 class="break-words text-sm leading-5 {!notification.read_at ? 'font-semibold' : 'font-medium'}">{notification.title}</h3>
                                    <p class="mt-1 break-words text-sm leading-5 text-muted-foreground">{notification.message}</p>
                                </Link>
                            </div>
                            {#if !notification.read_at}
                                <Link href={toUrl(NotificationController.read({ notification: notification.id }))} method="post" as="button" class="min-h-11 shrink-0 self-start rounded-md px-2 text-xs text-muted-foreground opacity-100 hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100">
                                    Tandai dibaca
                                </Link>
                            {/if}
                        </article>
                    {/each}
                </div>
            {/if}
        </section>
    </div>
</div>
