<?php

namespace App\Http\Requests;

use App\Models\TaskBlocker;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskBlockerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $blocker = $this->route('blocker');

        return $blocker instanceof TaskBlocker && $this->user()?->can('update', $blocker->task) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:active,resolved'],
            'resolution_note' => ['nullable', 'string', 'max:3000'],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'target_date' => ['nullable', 'date'],
        ];
    }
}
