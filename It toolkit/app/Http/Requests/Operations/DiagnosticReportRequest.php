<?php

namespace App\Http\Requests\Operations;

use App\Models\DiagnosticReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DiagnosticReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $clean = static fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null;

        $this->merge([
            'hostname' => $clean($this->input('hostname')),
            'serial_number' => $clean($this->input('serial_number')),
            'device_user' => $clean($this->input('device_user')),
            'department_id' => $this->input('department_id') ?: null,
            'location_id' => $this->input('location_id') ?: null,
            'script_id' => $this->input('script_id') ?: null,
            'symptom' => $clean($this->input('symptom')),
            'verdict' => $clean($this->input('verdict')) ?? 'inconclusive',
            'summary' => $clean($this->input('summary')),
            'raw_output' => is_string($this->input('raw_output')) && trim($this->input('raw_output')) !== ''
                ? str_replace(["\r\n", "\r"], "\n", $this->input('raw_output'))
                : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'hostname' => ['required', 'string', 'max:120'],
            'serial_number' => ['nullable', 'string', 'max:120'],
            'device_user' => ['nullable', 'string', 'max:120'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
            'script_id' => ['nullable', 'integer', Rule::exists('tk_scripts', 'id')],
            'symptom' => ['required', 'string', 'max:200'],
            'verdict' => ['required', 'string', Rule::in(array_keys(DiagnosticReport::VERDICTS))],
            'summary' => ['required', 'string', 'max:500'],
            'raw_output' => ['nullable', 'string', 'max:200000'],
            'checked_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hostname.required' => 'Nama perangkat / Hostname wajib diisi.',
            'symptom.required' => 'Keluhan atau gejala pemeriksaan wajib diisi.',
            'verdict.required' => 'Status hasil pemeriksaan wajib dipilih.',
            'verdict.in' => 'Status hasil pemeriksaan tidak valid.',
            'summary.required' => 'Kesimpulan atau langkah lanjutan wajib diisi.',
            'summary.max' => 'Kesimpulan maksimal 500 karakter.',
        ];
    }
}
