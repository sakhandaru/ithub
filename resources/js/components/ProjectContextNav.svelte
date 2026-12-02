<script lang="ts">
    import Column from 'carbon-icons-svelte/lib/Column.svelte';
    import Calendar from 'carbon-icons-svelte/lib/Calendar.svelte';
    import ChartLine from 'carbon-icons-svelte/lib/ChartLine.svelte';
    import List from 'carbon-icons-svelte/lib/List.svelte';
    import TaskController from '@/actions/App/Http/Controllers/TaskController';
    import SegmentedControl from '@/components/SegmentedControl.svelte';
    import { toUrl } from '@/lib/utils';

    type Workspace = { id: string };
    type Project = { id: string };
    type NavKey = 'overview' | 'tasks' | 'board' | 'calendar' | 'gantt' | 'dashboard' | 'milestone' | 'activity';

    let { workspace, project, active, taskQuery = {} }: { workspace: Workspace; project: Project; active: NavKey; taskQuery?: Record<string, string | number | undefined> } = $props();

    const items = $derived([
        { key: 'tasks' as NavKey, label: 'Task', href: toUrl(TaskController.index({ workspace: workspace.id, project: project.id }, { query: { ...taskQuery, view: 'list' } })), icon: List },
        { key: 'board' as NavKey, label: 'Board', href: toUrl(TaskController.index({ workspace: workspace.id, project: project.id }, { query: { ...taskQuery, view: 'board' } })), icon: Column },
        { key: 'calendar' as NavKey, label: 'Calendar', href: toUrl(TaskController.index({ workspace: workspace.id, project: project.id }, { query: { ...taskQuery, view: 'calendar' } })), icon: Calendar },
        { key: 'gantt' as NavKey, label: 'Gantt', href: toUrl(TaskController.index({ workspace: workspace.id, project: project.id }, { query: { ...taskQuery, view: 'gantt' } })), icon: ChartLine },
    ]);
</script>

<SegmentedControl items={items} {active} iconOnly class="w-32" ariaLabel="Tampilan Task Project" />
