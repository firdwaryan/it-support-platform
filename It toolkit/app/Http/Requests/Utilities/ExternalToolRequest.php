<?php

namespace App\Http\Requests\Utilities;

use App\Models\ExternalTool;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExternalToolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $clean = static fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null;

        $this->merge([
            'name' => $clean($this->input('name')),
            'category' => $clean($this->input('category')),
            'platform' => $clean($this->input('platform')) ?? 'Windows',
            'url' => $clean($this->input('url')),
            'description' => $clean($this->input('description')),
            'notes' => $clean($this->input('notes')),
            'is_free' => $this->has('is_free') ? $this->boolean('is_free') : true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', Rule::in(array_keys(ExternalTool::CATEGORIES))],
            'platform' => ['required', 'string', Rule::in(array_keys(ExternalTool::PLATFORMS))],
            'url' => ['required', 'url:http,https', 'max:255'],
            'description' => ['required', 'string', 'max:350'],
            'is_free' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama aplikasi wajib diisi.',
            'category.required' => 'Kategori wajib dipilih.',
            'url.required' => 'URL resmi aplikasi wajib diisi.',
            'url.url' => 'URL harus diawali http:// atau https:// yang valid.',
            'description.required' => 'Deskripsi singkat wajib diisi.',
        ];
    }
}
