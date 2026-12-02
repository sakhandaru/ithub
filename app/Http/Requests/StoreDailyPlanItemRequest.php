<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDailyPlanItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'plan_date' => ['required', 'date'],
            'task_id' => ['required', 'ulid', 'exists:tasks,id'],
            'category' => ['sometimes', Rule::in(['focus', 'supporting', 'optional'])],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $task = Task::query()->with('project')->find($this->input('task_id'));
            if (! $task || $task->assignee_id !== $this->user()?->id || ! $this->user()?->can('view', $task)) {
                $validator->errors()->add('task_id', 'Task harus menjadi tanggung jawab Anda dan dapat diakses.');
            }
        }];
    }
}
