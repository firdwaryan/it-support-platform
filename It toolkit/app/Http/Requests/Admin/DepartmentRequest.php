<?php

namespace App\Http\Requests\Admin;

use App\Models\Department;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name');
        $description = is_string($this->input('description')) && trim($this->input('description')) !== ''
            ? trim($this->input('description'))
            : null;

        $this->merge([
            'name' => $name,
            'description' => $description,
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var ?Department $department */
        $department = $this->route('department');

        return [
            'name' => [
                'required',
                'string',
                'max:191',
                Rule::unique('departments', 'name')->ignore($department?->id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama departemen wajib diisi.',
            'name.max' => 'Nama departemen maksimal 191 karakter.',
            'name.unique' => 'Nama departemen sudah terdaftar.',
            'description.max' => 'Keterangan maksimal 500 karakter.',
        ];
    }
}
