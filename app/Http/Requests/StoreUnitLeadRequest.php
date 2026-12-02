<?php

namespace App\Http\Requests;

use App\Models\Unit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreUnitLeadRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $unit = $this->route('unit');

        return $unit instanceof Unit && $this->user()?->can('update', $unit) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['user_id' => ['required', 'integer', 'exists:users,id']];
    }

    protected function prepareForValidation(): void
    {
        $unit = $this->route('unit');
        if ($unit instanceof Unit && ! $unit->memberships()->where('user_id', $this->integer('user_id'))->exists()) {
            $this->merge(['user_id' => null]);
        }
    }
}
