<?php

namespace App\Http\Requests;

use App\Enums\ProjectRole;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && $this->user()?->can('create', [Task::class, $project]) === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'],
            'expected_outcome' => ['nullable', 'string', 'max:10000'],
            'status' => ['sometimes', Rule::enum(TaskStatus::class)],
            'priority' => ['nullable', 'string', Rule::in(['urgent', 'high', 'medium', 'low'])],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'requester_id' => ['nullable', 'integer', 'exists:users,id'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'milestone_id' => ['nullable', 'ulid', 'exists:milestones,id'],
            'module_id' => ['nullable', 'ulid', 'exists:modules,id'],
            'release_id' => ['nullable', 'ulid', 'exists:releases,id'],
            'label_ids' => ['nullable', 'array'],
            'label_ids.*' => ['required', 'ulid', 'distinct', 'exists:labels,id'],
            'new_label' => ['nullable', 'string', 'max:60'],
            'mentioned_user_ids' => ['nullable', 'array'],
            'mentioned_user_ids.*' => ['integer', 'distinct', 'exists:users,id'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:'.config('sitop.attachments.max_size_kilobytes'), 'mimes:'.implode(',', config('sitop.attachments.allowed_extensions', []))],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $project = $this->route('project');
            if (! $project instanceof Project) {
                return;
            }

            if (filled($this->input('new_label')) && $project->labels()->where('name', trim((string) $this->input('new_label')))->exists()) {
                $validator->errors()->add('new_label', 'Tag dengan nama tersebut sudah ada di Project ini.');
            }

            $labelIds = $this->input('label_ids', []);
            if (is_array($labelIds) && $labelIds !== [] && $project->labels()->whereIn('id', $labelIds)->count() !== count($labelIds)) {
                $validator->errors()->add('label_ids', 'Semua tag harus berasal dari Project yang sama.');
            }

            foreach (['assignee_id', 'requester_id'] as $field) {
                $userId = $this->integer($field);
                if ($userId === 0) {
                    continue;
                }

                $membership = $project->memberships()->where('user_id', $userId)->first();
                if ($field === 'assignee_id' && (! $membership || ! in_array((string) $membership->getRawOriginal('role'), [ProjectRole::ProjectAdmin->value, ProjectRole::Contributor->value], true))) {
                    $validator->errors()->add($field, 'PIC Task harus Project Admin atau Contributor di Project ini.');
                }
                if ($field === 'requester_id' && ! $membership) {
                    $validator->errors()->add($field, 'Pemohon harus menjadi anggota Project.');
                }
            }

            $mentionedUserIds = collect($this->input('mentioned_user_ids', []))->map(fn (mixed $id): int => (int) $id);
            if ($mentionedUserIds->isNotEmpty() && $project->memberships()->whereIn('user_id', $mentionedUserIds)->count() !== $mentionedUserIds->count()) {
                $validator->errors()->add('mentioned_user_ids', 'Orang yang ditandai harus menjadi anggota Project.');
            }

            $milestoneId = $this->input('milestone_id');
            if ($milestoneId !== null && ! $project->milestones()->whereKey($milestoneId)->exists()) {
                $validator->errors()->add('milestone_id', 'Milestone harus berasal dari Project yang sama.');
            }

            $moduleId = $this->input('module_id');
            if ($moduleId !== null && ! $project->modules()->whereKey($moduleId)->exists()) {
                $validator->errors()->add('module_id', 'Modul harus berasal dari Project yang sama.');
            }

            $releaseId = $this->input('release_id');
            if ($releaseId !== null && ! $project->releases()->whereKey($releaseId)->exists()) {
                $validator->errors()->add('release_id', 'Rilis harus berasal dari Project yang sama.');
            }

            $startDate = $this->input('start_date');
            $dueDate = $this->input('due_date');
            if ($startDate !== null && $dueDate !== null && $startDate > $dueDate) {
                $validator->errors()->add('start_date', 'Tanggal mulai tidak boleh setelah deadline.');
            }
        }];
    }
}
