<?php

namespace App\Http\Requests\Admin;

use App\Models\Supplier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierRequest extends FormRequest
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
            'contact' => $clean($this->input('contact')),
            'phone' => $clean($this->input('phone')),
            'email' => $clean($this->input('email')),
            'city' => $clean($this->input('city')),
            'address' => $clean($this->input('address')),
            'notes' => $clean($this->input('notes')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var ?Supplier $supplier */
        $supplier = $this->route('supplier');

        return [
            'name' => [
                'required',
                'string',
                'max:191',
                Rule::unique('suppliers', 'name')->ignore($supplier?->id),
            ],
            'contact' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:35'],
            'email' => ['nullable', 'email', 'max:150'],
            'city' => ['nullable', 'string', 'max:191'],
            'address' => ['nullable', 'string', 'max:250'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama pemasok / vendor wajib diisi.',
            'name.unique' => 'Nama pemasok sudah terdaftar.',
            'email.email' => 'Format email pemasok tidak valid.',
        ];
    }
}
