<?php

namespace App\Http\Requests\Documentation;

use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $clean = static fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null;

        $this->merge([
            'type' => $clean($this->input('type')) ?? Document::TYPE_KB,
            'title' => $clean($this->input('title')),
            'category' => $clean($this->input('category')),
            'summary' => $clean($this->input('summary')),
            'content' => is_string($this->input('content')) ? str_replace(["\r\n", "\r"], "\n", trim($this->input('content'))) : null,
            'version' => $clean($this->input('version')) ?? '1.0',
            'status' => $clean($this->input('status')) ?? 'published',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(array_keys(Document::TYPES))],
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', Rule::in(array_keys(Document::CATEGORIES))],
            'summary' => ['required', 'string', 'max:400'],
            'content' => ['required', 'string', 'max:200000'],
            'version' => ['required', 'string', 'max:20'],
            'status' => ['required', 'string', Rule::in(array_keys(Document::STATUSES))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul dokumen wajib diisi.',
            'category.required' => 'Kategori wajib dipilih.',
            'summary.required' => 'Ringkasan singkat wajib diisi.',
            'content.required' => 'Isi dokumen wajib diisi.',
            'version.required' => 'Versi dokumen wajib diisi.',
        ];
    }
}
