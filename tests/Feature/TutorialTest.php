<?php

use App\Enums\SystemRole;
use App\Models\AuditLog;
use App\Models\Tutorial;
use App\Models\TutorialChapterCompletion;
use App\Models\User;

it('lets admins publish a tutorial with ordered chapters', function () {
    $admin = User::factory()->create(['system_role' => SystemRole::Admin]);

    $this->actingAs($admin)
        ->post(route('guide.manage.store'), [
            'title' => 'Panduan onboarding',
            'summary' => 'Panduan kerja anggota baru.',
            'is_published' => '1',
            'chapters' => [
                ['title' => 'Kenali Unit', 'content' => '{"type":"doc","content":[{"type":"paragraph"}]}'],
                ['title' => 'Buat Task', 'content' => '{"type":"doc","content":[{"type":"paragraph"}]}'],
            ],
        ])
        ->assertRedirect();

    $tutorial = Tutorial::query()->with('chapters')->firstOrFail();

    expect($tutorial->title)->toBe('Panduan onboarding')
        ->and($tutorial->is_published)->toBeTrue()
        ->and($tutorial->chapters)->toHaveCount(2)
        ->and($tutorial->chapters[0]->title)->toBe('Kenali Unit')
        ->and($tutorial->chapters[1]->position)->toBe(2)
        ->and(AuditLog::query()->where('action', 'tutorial.created')->exists())->toBeTrue();
});

it('forbids non-admin roles from managing tutorials', function (SystemRole $role) {
    $user = User::factory()->create(['system_role' => $role]);

    $this->actingAs($user)
        ->get(route('guide.manage'))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('guide.manage.store'), [])
        ->assertForbidden();
})->with([
    'user' => SystemRole::User,
    'auditor' => SystemRole::Auditor,
]);

it('shows published tutorials to users and keeps drafts admin-only', function () {
    $user = User::factory()->create();
    $published = Tutorial::factory()->create(['is_published' => true]);
    $publishedChapter = $published->chapters()->create([
        'title' => 'Langkah pertama',
        'content' => '{"type":"doc","content":[{"type":"paragraph"}]}',
        'position' => 1,
    ]);
    $draft = Tutorial::factory()->create(['is_published' => false]);
    $draft->chapters()->create([
        'title' => 'Catatan draft',
        'content' => '{"type":"doc","content":[{"type":"paragraph"}]}',
        'position' => 1,
    ]);

    $this->actingAs($user)
        ->get(route('guide'))
        ->assertInertia(fn ($page) => $page
            ->component('Guide')
            ->has('tutorials', 1)
            ->where('tutorials.0.id', $published->id));

    $this->actingAs($user)
        ->get(route('guide.tutorials.show', ['tutorial' => $published->slug]))
        ->assertInertia(fn ($page) => $page
            ->component('tutorials/Show')
            ->where('tutorial.selectedChapter.id', $publishedChapter->id));

    $this->actingAs($user)
        ->get(route('guide.tutorials.show', ['tutorial' => $draft->slug]))
        ->assertForbidden();
});

it('stores chapter completion separately for each user', function () {
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();
    $tutorial = Tutorial::factory()->create(['is_published' => true]);
    $chapter = $tutorial->chapters()->create([
        'title' => 'Selesaikan onboarding',
        'content' => '{"type":"doc","content":[{"type":"paragraph"}]}',
        'position' => 1,
    ]);
    $chapterUrl = route('guide.tutorials.chapters.complete', ['tutorial' => $tutorial->slug, 'chapter' => $chapter->id]);

    $this->actingAs($firstUser)->post($chapterUrl)->assertRedirect();

    $this->actingAs($firstUser)
        ->get(route('guide.tutorials.show', ['tutorial' => $tutorial->slug]))
        ->assertInertia(fn ($page) => $page->where('tutorial.selectedChapter.completed', true));

    $this->actingAs($secondUser)
        ->get(route('guide.tutorials.show', ['tutorial' => $tutorial->slug]))
        ->assertInertia(fn ($page) => $page->where('tutorial.selectedChapter.completed', false));
});

it('updates chapter order and deletes completion when a chapter is removed', function () {
    $admin = User::factory()->create(['system_role' => SystemRole::Admin]);
    $tutorial = Tutorial::factory()->create(['is_published' => true]);
    $firstChapter = $tutorial->chapters()->create([
        'title' => 'Bab satu',
        'content' => '{"type":"doc","content":[{"type":"paragraph"}]}',
        'position' => 1,
    ]);
    $removedChapter = $tutorial->chapters()->create([
        'title' => 'Bab yang dihapus',
        'content' => '{"type":"doc","content":[{"type":"paragraph"}]}',
        'position' => 2,
    ]);
    $reader = User::factory()->create();
    $removedChapter->completions()->create(['user_id' => $reader->id, 'completed_at' => now()]);

    $this->actingAs($admin)
        ->put(route('guide.manage.update', ['tutorial' => $tutorial->slug]), [
            'title' => $tutorial->title,
            'summary' => $tutorial->summary,
            'is_published' => '1',
            'chapters' => [
                ['id' => $firstChapter->id, 'title' => 'Bab satu', 'content' => $firstChapter->content],
                ['title' => 'Bab baru', 'content' => '{"type":"doc","content":[{"type":"paragraph"}]}'],
            ],
        ])
        ->assertRedirect();

    expect($firstChapter->fresh()->position)->toBe(1)
        ->and($tutorial->chapters()->count())->toBe(2)
        ->and($removedChapter->fresh())->toBeNull()
        ->and(TutorialChapterCompletion::query()->where('tutorial_chapter_id', $removedChapter->id)->exists())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'tutorial.updated')->exists())->toBeTrue();
});

it('rejects chapter content that is not a Tiptap document', function () {
    $admin = User::factory()->create(['system_role' => SystemRole::Admin]);

    $this->actingAs($admin)
        ->from(route('guide.manage.create'))
        ->post(route('guide.manage.store'), [
            'title' => 'Konten tidak valid',
            'is_published' => '0',
            'chapters' => [['title' => 'Bab satu', 'content' => '{"type":"paragraph"}']],
        ])
        ->assertSessionHasErrors('chapters.0.content');

    expect(Tutorial::query()->exists())->toBeFalse();
});
