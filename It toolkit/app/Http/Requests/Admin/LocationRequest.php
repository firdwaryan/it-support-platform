<?php

namespace App\Http\Requests\Admin;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name');
        $address = is_string($this->input('address')) && trim($this->input('address')) !== ''
            ? trim($this->input('address'))
            : null;
        $city = is_string($this->input('city')) && trim($this->input('city')) !== ''
            ? trim($this->input('city'))
            : null;
        $notes = is_string($this->input('notes')) && trim($this->input('notes')) !== ''
            ? trim($this->input('notes'))
            : null;

        $this->merge([
            'name' => $name,
            'address' => $address,
            'city' => $city,
            'notes' => $notes,
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var ?Location $location */
        $location = $this->route('location');

        return [
            'name' => [
                'required',
                'string',
                'max:191',
                Rule::unique('locations', 'name')->ignore($location?->id),
            ],
            'address' => ['nullable', 'string', 'max:191'],
            'city' => ['nullable', 'string', 'max:191'],
            'notes' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lokasi wajib diisi.',
            'name.max' => 'Nama lokasi maksimal 191 karakter.',
            'name.unique' => 'Nama lokasi sudah terdaftar.',
            'address.max' => 'Alamat maksimal 191 karakter.',
            'city.max' => 'Kota maksimal 191 karakter.',
            'notes.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}
