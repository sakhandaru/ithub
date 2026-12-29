<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task && $this->user()?->can('comment', $task) === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:10000'],
            'mentioned_user_ids' => ['nullable', 'array'],
            'mentioned_user_ids.*' => ['integer', 'distinct', 'exists:users,id'],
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

            $mentionedUserIds = collect($this->input('mentioned_user_ids', []))->map(fn (mixed $id): int => (int) $id);
            if ($mentionedUserIds->isNotEmpty() && $project->memberships()->whereIn('user_id', $mentionedUserIds)->count() !== $mentionedUserIds->count()) {
                $validator->errors()->add('mentioned_user_ids', 'Orang yang ditandai harus menjadi anggota Project.');
            }
        }];
    }
}
