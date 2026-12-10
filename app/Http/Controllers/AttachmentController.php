<?php

namespace App\Http\Controllers;

use App\Actions\Attachments\DeleteAttachment;
use App\Actions\Attachments\StoreAttachment;
use App\Http\Requests\StoreAttachmentRequest;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\Task;
use App\Models\Workspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function store(StoreAttachmentRequest $request, Workspace $workspace, Project $project, Task $task, StoreAttachment $storeAttachment): RedirectResponse|JsonResponse
    {
        $attachment = $storeAttachment->handle($request->user(), $task, $request->file('file'));
        if ($request->wantsJson()) {
            $parameters = [$workspace, $project, $task, $attachment];

            return response()->json(['attachment' => [
                'id' => $attachment->id,
                'original_name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'size' => $attachment->size,
                'download_url' => route('workspaces.projects.tasks.attachments.download', $parameters, false),
                'preview_url' => str_starts_with($attachment->mime_type, 'image/') || $attachment->mime_type === 'application/pdf'
                    ? route('workspaces.projects.tasks.attachments.preview', $parameters, false)
                    : null,
            ]], 201);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Attachment ditambahkan.']);

        return back();
    }

    public function preview(Workspace $workspace, Project $project, Task $task, Attachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $attachment);
        abort_unless(in_array($attachment->mime_type, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true), 404);
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->response($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(Workspace $workspace, Project $project, Task $task, Attachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $attachment);

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    public function destroy(Workspace $workspace, Project $project, Task $task, Attachment $attachment, DeleteAttachment $deleteAttachment): RedirectResponse
    {
        Gate::authorize('delete', $attachment);
        $deleteAttachment->handle(request()->user(), $attachment);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Attachment dihapus.']);

        return back();
    }
}
