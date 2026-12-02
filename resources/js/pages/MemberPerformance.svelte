<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import PersonChip from '@/components/PersonChip.svelte';
    import TaskController from '@/actions/App/Http/Controllers/TaskController';
    import { toUrl } from '@/lib/utils';

    type Member = { id: number; name: string; email: string };
    type Task = { id: string; identifier: string; title: string; status: string; active_blocker: boolean; project: { id: string; workspace_id: string; name: string; identifier: string } | null };
    let { member, isSelf, tasks }: { member: Member; isSelf: boolean; tasks: Task[] } = $props();
    const taskUrl = (task: Task): string => task.project ? toUrl(TaskController.show({ workspace: task.project.workspace_id, project: task.project.id, task: task.id })) : '#';
</script>

<AppHead title={`Profil kerja · ${member.name}`} />
<div class="mx-auto flex min-w-0 w-full max-w-5xl flex-col gap-6 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader title={isSelf ? 'Profil kerja saya' : `Profil kerja · ${member.name}`} description="Konteks tanggung jawab dan dukungan kerja yang dapat dibaca sesuai permission." />
    <section class="rounded-lg border border-border/80 bg-card px-4 py-4 sm:px-5"><PersonChip user={member} size="size-6" /><p class="mt-2 text-xs text-muted-foreground">{member.email}</p></section>
    <section class="rounded-lg border border-border/80 bg-card" aria-labelledby="member-tasks-title"><div class="border-b border-border/70 px-4 py-4 sm:px-5"><h2 id="member-tasks-title" class="text-sm font-semibold">Tanggung jawab aktif</h2><p class="mt-1 text-xs text-muted-foreground">Task yang dapat dilihat oleh actor saat ini. Buka detail untuk membantu atau redistribusi sesuai permission.</p></div>{#if tasks.length === 0}<p class="px-4 py-8 text-sm text-muted-foreground sm:px-5">Tidak ada Task yang dapat ditampilkan.</p>{:else}<div class="divide-y divide-border/70">{#each tasks as task (task.id)}<Link href={taskUrl(task)} class="block px-4 py-3 transition-colors hover:bg-accent/40"><div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="font-mono text-[11px] text-muted-foreground">{task.identifier} · {task.project?.name ?? 'Project'}</p><p class="mt-1 truncate text-sm font-medium">{task.title}</p></div>{#if task.active_blocker}<span class="rounded-full bg-rose-500/10 px-2 py-1 text-[11px] text-rose-700 dark:text-rose-300">Blocker</span>{/if}</div></Link>{/each}</div>{/if}</section>
</div>
