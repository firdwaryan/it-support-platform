<?php

namespace App\Http\Requests\Documentation;

use App\Models\ActivityReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActivityReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $clean = static fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null;

        $this->merge([
            'title' => $clean($this->input('title')),
            'category' => $clean($this->input('category')),
            'department_id' => $this->input('department_id') ?: null,
            'location_id' => $this->input('location_id') ?: null,
            'requester_name' => $clean($this->input('requester_name')),
            'status' => $clean($this->input('status')) ?? 'completed',
            'duration_minutes' => $this->input('duration_minutes') !== null && $this->input('duration_minutes') !== ''
                ? (int) $this->input('duration_minutes')
                : null,
            'description' => $clean($this->input('description')),
            'resolution' => $clean($this->input('resolution')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'activity_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', Rule::in(array_keys(ActivityReport::CATEGORIES))],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
            'requester_name' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'string', Rule::in(array_keys(ActivityReport::STATUSES))],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'description' => ['required', 'string', 'max:5000'],
            'resolution' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'activity_date.required' => 'Tanggal aktivitas wajib diisi.',
            'title.required' => 'Judul aktivitas wajib diisi.',
            'category.required' => 'Kategori aktivitas wajib dipilih.',
            'duration_minutes.min' => 'Durasi minimal 1 menit.',
            'duration_minutes.max' => 'Durasi maksimal 1440 menit (24 jam).',
            'description.required' => 'Uraian pekerjaan wajib diisi.',
        ];
    }
}
