<?php

namespace App\Http\Requests;

use App\Models\Tutorial;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveTutorialRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $tutorial = $this->route('tutorial');

        return $tutorial instanceof Tutorial
            ? (bool) $this->user()?->can('update', $tutorial)
            : (bool) $this->user()?->can('create', Tutorial::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'is_published' => ['required', 'boolean'],
            'chapters' => ['required', 'array', 'min:1', 'max:40'],
            'chapters.*' => ['required', 'array:id,title,content'],
            'chapters.*.id' => ['sometimes', 'nullable', 'ulid'],
            'chapters.*.title' => ['required', 'string', 'max:180'],
            'chapters.*.content' => ['required', 'string', 'json', 'max:1000000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $chapters = $this->input('chapters', []);

            if (! is_array($chapters)) {
                return;
            }

            foreach ($chapters as $index => $chapter) {
                if (! is_array($chapter)) {
                    continue;
                }

                if (! is_string($chapter['content'] ?? null)) {
                    continue;
                }

                $content = json_decode($chapter['content'], true);

                if (! is_array($content) || ($content['type'] ?? null) !== 'doc' || ! is_array($content['content'] ?? null)) {
                    $validator->errors()->add("chapters.{$index}.content", 'Konten chapter harus berupa dokumen rich text yang valid.');
                }
            }
        }];
    }
}
