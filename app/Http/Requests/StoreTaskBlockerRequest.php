<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTaskBlockerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task && $this->user()?->can('update', $task) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['dependency', 'capacity', 'decision', 'access', 'other'])],
            'description' => ['required', 'string', 'max:3000'],
            'help_needed' => ['nullable', 'string', 'max:2000'],
            'waiting_on' => ['nullable', 'string', 'max:255'],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'target_date' => ['nullable', 'date'],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $task = $this->route('task');
            $ownerId = $this->input('owner_id');

            if (! $task instanceof Task || $ownerId === null || $ownerId === '' || $validator->errors()->has('owner_id')) {
                return;
            }

            if (! $task->project->memberships()->where('user_id', (int) $ownerId)->exists()) {
                $validator->errors()->add('owner_id', 'Penanggung jawab harus menjadi anggota Project.');
            }
        }];
    }
}
