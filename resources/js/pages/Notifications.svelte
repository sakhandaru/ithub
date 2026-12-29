<script module lang="ts">
    import { index } from '@/routes/notifications';

    export const layout = { breadcrumbs: [{ title: 'Inbox', href: index() }] };
</script>

<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import { Badge } from '@/components/ui/badge';
    import Checkmark from 'carbon-icons-svelte/lib/Checkmark.svelte';
    import { toUrl } from '@/lib/utils';
    import { formatDate } from '@/lib/format-date';
    import NotificationController from '@/actions/App/Http/Controllers/NotificationController';
    import { index as notificationsIndex } from '@/routes/notifications';

    type Item = { id: string; kind?: string; title: string; message: string; url: string; read_at: string | null; created_at: string | null };

    let { notifications, unread, unreadCount }: { notifications: Item[]; unread: boolean; unreadCount: number } = $props();
    const workspaceTimezone = $derived(page.props.workspaceContext?.active?.timezone);
</script>

<AppHead title="Inbox" />
<div class="mx-auto flex w-full max-w-4xl flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader
        title="Inbox"
        description={unreadCount > 0 ? `${unreadCount} belum dibaca` : 'Notifikasi terbaru'}
    >
        {#snippet actions()}
            {#if unreadCount > 0}
                <Link href={toUrl(NotificationController.readAll())} method="post" as="button" class="inline-flex min-h-10 items-center rounded-md px-3 text-sm text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                    Tandai semua dibaca
                </Link>
            {/if}
        {/snippet}
    </PageHeader>

    <nav class="flex gap-5 border-b border-border" aria-label="Filter inbox">
        <Link href={toUrl(notificationsIndex())} aria-current={!unread ? 'page' : undefined} class="flex min-h-11 items-center gap-2 border-b-2 px-1 text-sm {!unread ? 'border-primary font-medium text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground'}">
            Semua
        </Link>
        <Link href={toUrl(notificationsIndex({ query: { unread: 1 } }))} aria-current={unread ? 'page' : undefined} class="flex min-h-11 items-center gap-2 border-b-2 px-1 text-sm {unread ? 'border-primary font-medium text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground'}">
            Belum dibaca
            {#if unreadCount > 0}<Badge variant="secondary" class="px-1.5 py-0 text-xs">{unreadCount}</Badge>{/if}
        </Link>
    </nav>

    <section class="min-w-0" aria-label={unread ? 'Notifikasi belum dibaca' : 'Semua notifikasi'}>
        {#if notifications.length === 0}
            <div class="border-b border-border py-12 text-center">
                <h2 class="text-sm font-medium">{unread ? 'Semua sudah dibaca' : 'Belum ada notifikasi'}</h2>
                <p class="mt-1 text-sm text-muted-foreground">{unread ? 'Notifikasi baru akan muncul di sini.' : 'Notifikasi terbaru akan muncul di sini.'}</p>
            </div>
        {:else}
            <div class="divide-y divide-border">
                {#each notifications as notification (notification.id)}
                    <article class="group flex min-w-0 items-start gap-3 py-4 sm:items-center sm:gap-4">
                        <span class="mt-1.5 size-2 shrink-0 rounded-full sm:mt-0 {!notification.read_at ? 'bg-primary' : 'bg-transparent'}" aria-hidden="true"></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex min-w-0 flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between sm:gap-4">
                                <Link href={notification.url} class="min-w-0 break-words rounded-sm text-sm leading-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring {!notification.read_at ? 'font-semibold' : 'font-medium'}">
                                    {notification.title}
                                </Link>
                                <time class="shrink-0 text-xs text-muted-foreground">{formatDate(notification.created_at, workspaceTimezone)}</time>
                            </div>
                            <p class="mt-1 truncate text-sm text-muted-foreground">{notification.message}</p>
                        </div>
                        {#if !notification.read_at}
                            <Link href={toUrl(NotificationController.read({ notification: notification.id }))} method="post" as="button" aria-label={`Tandai “${notification.title}” sudah dibaca`} class="inline-flex size-10 shrink-0 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                                <Checkmark class="size-4" aria-hidden="true" />
                            </Link>
                        {/if}
                    </article>
                {/each}
            </div>
        {/if}
    </section>
</div>
