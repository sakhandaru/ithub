<?php

namespace App\Http\Requests;

use App\Models\Meeting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMeetingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $meeting = $this->route('meeting');

        return $meeting instanceof Meeting
            ? (bool) $this->user()?->can('update', $meeting)
            : (bool) $this->user()?->canMutate();
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'], 'held_at' => ['nullable', 'date'],
            'organizer' => ['nullable', 'string', 'max:180'], 'agenda' => ['nullable', 'string'],
            'discussion' => ['nullable', 'string'], 'decisions' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['draft', 'completed'])],
            'project_id' => ['nullable', 'ulid', 'exists:projects,id'],
            'unit_ids' => ['sometimes', 'array'], 'unit_ids.*' => ['ulid', 'distinct', 'exists:units,id'],
            'participant_ids' => ['sometimes', 'array'], 'participant_ids.*' => ['integer', 'distinct', 'exists:users,id'],
            'action_items' => ['sometimes', 'array'], 'action_items.*.description' => ['nullable', 'string', 'max:500'],
            'action_items.*.id' => ['sometimes', 'ulid'],
            'action_items.*.assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'action_items.*.due_date' => ['nullable', 'date'],
        ];
    }
}
