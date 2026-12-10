<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditLog;
use App\Actions\Tutorials\SaveTutorial;
use App\Http\Requests\SaveTutorialRequest;
use App\Models\Tutorial;
use App\Models\TutorialChapter;
use App\Models\TutorialChapterCompletion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TutorialController extends Controller
{
    public function guide(Request $request): Response
    {
        Gate::authorize('viewAny', Tutorial::class);

        return Inertia::render('Guide', [
            'tutorials' => Tutorial::query()
                ->where('is_published', true)
                ->withCount('chapters')
                ->orderBy('title')
                ->get(),
            'canManageTutorials' => (bool) $request->user()?->can('create', Tutorial::class),
        ]);
    }

    public function show(Request $request, Tutorial $tutorial): Response
    {
        Gate::authorize('view', $tutorial);

        $tutorial->load(['chapters.completions' => fn ($query) => $query->whereBelongsTo($request->user())]);
        $chapters = $tutorial->chapters->map(fn (TutorialChapter $chapter): array => [
            'id' => $chapter->id,
            'title' => $chapter->title,
            'completed' => $chapter->completions->isNotEmpty(),
            'content' => $chapter->content,
        ])->values();
        $selectedChapter = $chapters->firstWhere('id', $request->string('chapter')->toString()) ?? $chapters->first();

        return Inertia::render('tutorials/Show', [
            'tutorial' => [
                'id' => $tutorial->id,
                'slug' => $tutorial->slug,
                'title' => $tutorial->title,
                'summary' => $tutorial->summary,
                'canManage' => (bool) $request->user()?->can('update', $tutorial),
                'chapters' => $chapters->map(fn (array $chapter): array => [
                    'id' => $chapter['id'],
                    'title' => $chapter['title'],
                    'completed' => $chapter['completed'],
                ]),
                'selectedChapter' => $selectedChapter,
            ],
        ]);
    }

    public function manage(): Response
    {
        Gate::authorize('create', Tutorial::class);

        return Inertia::render('tutorials/Manage', [
            'tutorials' => Tutorial::query()->withCount('chapters')->orderByDesc('updated_at')->get(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Tutorial::class);

        return Inertia::render('tutorials/Editor', ['tutorial' => null]);
    }

    public function store(SaveTutorialRequest $request, SaveTutorial $saveTutorial): RedirectResponse
    {
        $tutorial = $saveTutorial->handle($request->user(), $request->validated());

        return to_route('guide.tutorials.show', ['tutorial' => $tutorial->slug]);
    }

    public function edit(Tutorial $tutorial): Response
    {
        Gate::authorize('update', $tutorial);
        $tutorial->load('chapters');

        return Inertia::render('tutorials/Editor', [
            'tutorial' => [
                'id' => $tutorial->id,
                'title' => $tutorial->title,
                'summary' => $tutorial->summary,
                'is_published' => $tutorial->is_published,
                'chapters' => $tutorial->chapters->map(fn (TutorialChapter $chapter): array => [
                    'id' => $chapter->id,
                    'title' => $chapter->title,
                    'content' => $chapter->content,
                ])->values(),
            ],
        ]);
    }

    public function update(SaveTutorialRequest $request, Tutorial $tutorial, SaveTutorial $saveTutorial): RedirectResponse
    {
        $tutorial = $saveTutorial->handle($request->user(), $request->validated(), $tutorial);

        return to_route('guide.tutorials.show', ['tutorial' => $tutorial->slug]);
    }

    public function destroy(Tutorial $tutorial, RecordAuditLog $recordAuditLog): RedirectResponse
    {
        Gate::authorize('delete', $tutorial);

        DB::transaction(function () use ($tutorial, $recordAuditLog): void {
            $recordAuditLog->handle(
                auditable: $tutorial,
                action: 'tutorial.deleted',
                actor: request()->user(),
                workspace: null,
                before: [...$tutorial->only(['title', 'summary', 'is_published']), 'chapter_count' => $tutorial->chapters()->count()],
            );
            $tutorial->delete();
        });

        return to_route('guide.manage');
    }

    public function complete(Request $request, Tutorial $tutorial, TutorialChapter $chapter): RedirectResponse
    {
        Gate::authorize('view', $tutorial);
        $chapter = $tutorial->chapters()->whereKey($chapter->getKey())->firstOrFail();
        $user = $request->user();

        $chapter->completions()->firstOrCreate(
            ['user_id' => $user->getKey()],
            ['completed_at' => now()],
        );

        return back();
    }

    public function reopen(Request $request, Tutorial $tutorial, TutorialChapter $chapter): RedirectResponse
    {
        Gate::authorize('view', $tutorial);
        $chapter = $tutorial->chapters()->whereKey($chapter->getKey())->firstOrFail();

        TutorialChapterCompletion::query()
            ->whereBelongsTo($chapter, 'chapter')
            ->whereBelongsTo($request->user())
            ->delete();

        return back();
    }
}
