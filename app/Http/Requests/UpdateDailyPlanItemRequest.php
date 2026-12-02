<?php

namespace App\Http\Requests;

use App\Models\DailyPlanItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDailyPlanItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $item = $this->route('item');

        return $item instanceof DailyPlanItem && $item->dailyPlan()->where('user_id', $this->user()?->id)->exists();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category' => ['sometimes', Rule::in(['focus', 'supporting', 'optional'])],
            'state' => ['sometimes', Rule::in(['planned', 'started', 'completed', 'carried_over', 'removed'])],
            'position' => ['sometimes', 'integer', 'min:0', 'max:999'],
            'carried_over_to' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
