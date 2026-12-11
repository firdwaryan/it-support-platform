<?php

namespace App\Http\Requests;

use App\Models\Script;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScriptRequest extends FormRequest
{
    /**
     * Belum menggunakan sistem autentikasi pada Phase 2.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalisasi input ringan sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => is_string($this->input('title')) ? trim($this->input('title')) : $this->input('title'),
            'description' => is_string($this->input('description')) ? trim($this->input('description')) : $this->input('description'),
            'filename' => is_string($this->input('filename')) ? trim($this->input('filename')) : $this->input('filename'),
            'notes' => is_string($this->input('notes')) && trim($this->input('notes')) !== ''
                ? trim($this->input('notes'))
                : null,
            'requires_admin' => $this->boolean('requires_admin'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', Rule::in(array_keys(Script::categories()))],
            'description' => ['required', 'string', 'max:500'],
            'filename' => [
                'required',
                'string',
                'max:120',
                'regex:/^[A-Za-z0-9][A-Za-z0-9._\-\s]*(\.bat)?$/i',
            ],
            'content' => ['required', 'string', 'max:65000'],
            'requires_admin' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul script wajib diisi.',
            'title.max' => 'Judul script maksimal 150 karakter.',
            'category.required' => 'Kategori script wajib dipilih.',
            'category.in' => 'Kategori yang dipilih tidak valid.',
            'description.required' => 'Deskripsi singkat wajib diisi.',
            'description.max' => 'Deskripsi maksimal 500 karakter.',
            'filename.required' => 'Nama file .bat wajib diisi.',
            'filename.max' => 'Nama file maksimal 120 karakter.',
            'filename.regex' => 'Nama file hanya boleh diawali huruf/angka dan berisi huruf, angka, titik, garis bawah, atau tanda hubung (akhiran .bat opsional).',
            'content.required' => 'Isi script .bat wajib diisi.',
            'content.max' => 'Isi script melebihi batas ukuran yang diizinkan.',
            'notes.max' => 'Catatan penggunaan maksimal 2000 karakter.',
        ];
    }
}
