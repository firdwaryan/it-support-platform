<?php

namespace App\Http\Requests\Admin;

use App\Models\AppSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AppSettingRequest extends FormRequest
{
    /**
     * Sistem autentikasi/RBAC akan dibangun pada Phase 2B.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalize = static fn (mixed $value): ?string => is_string($value) && trim($value) !== ''
            ? trim($value)
            : null;

        $normalized = [];
        foreach (array_keys(AppSetting::LABELS) as $key) {
            if ($this->has($key)) {
                $val = $normalize($this->input($key));
                if ($key === 'company_code' && $val !== null) {
                    $val = strtoupper($val);
                }
                $normalized[$key] = $val;
            }
        }

        $this->merge($normalized);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // 1. Profil Perusahaan & Layanan IT
            'app_name' => ['required', 'string', 'max:100'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'company_code' => ['nullable', 'string', 'max:20', 'regex:/^[A-Z0-9._-]+$/'],
            'company_address' => ['nullable', 'string', 'max:255'],
            'company_logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'remove_company_logo' => ['nullable', 'boolean'],
            'it_department_name' => ['nullable', 'string', 'max:120'],
            'support_email' => ['nullable', 'email', 'max:150'],
            'support_phone' => ['nullable', 'string', 'max:60'],
            'service_hours' => ['nullable', 'string', 'max:120'],

            // 2. Regional & Standar Penomoran Dokumen
            'timezone' => ['nullable', 'string', Rule::in(array_keys(AppSetting::TIMEZONES))],
            'currency' => ['nullable', 'string', Rule::in(array_keys(AppSetting::CURRENCIES))],
            'date_format' => ['nullable', 'string', Rule::in(array_keys(AppSetting::DATE_FORMATS))],
            'prefix_pr' => ['nullable', 'string', 'max:30'],
            'prefix_report' => ['nullable', 'string', 'max:30'],
            'prefix_sop' => ['nullable', 'string', 'max:30'],

            // 3. Standar Lingkungan IT Perusahaan
            'ad_domain' => ['nullable', 'string', 'max:120'],
            'internal_dns' => ['nullable', 'string', 'max:120'],
            'network_gateway' => ['nullable', 'string', 'max:120'],
            'proxy_or_ntp' => ['nullable', 'string', 'max:150'],
            'hostname_standard' => ['nullable', 'string', 'max:120'],

            // 4. Tautan Aplikasi Internal
            'itam_url' => ['nullable', 'url:http,https', 'max:255'],
            'ticketing_url' => ['nullable', 'url:http,https', 'max:255'],
            'monitoring_url' => ['nullable', 'url:http,https', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'app_name.required' => 'Nama aplikasi wajib diisi.',
            'app_name.max' => 'Nama aplikasi maksimal 100 karakter.',
            'company_code.regex' => 'Kode perusahaan hanya boleh huruf kapital, angka, titik, atau tanda hubung.',
            'support_email.email' => 'Format email helpdesk tidak valid.',
            'timezone.in' => 'Zona waktu yang dipilih tidak valid.',
            'currency.in' => 'Mata uang yang dipilih tidak valid.',
            'date_format.in' => 'Format tanggal yang dipilih tidak valid.',
            'itam_url.url' => 'URL ITAM harus berupa alamat http:// atau https:// yang valid (atau kosongkan jika belum dihubungkan).',
            'ticketing_url.url' => 'URL Sistem Ticketing harus berupa alamat http:// atau https:// yang valid.',
            'monitoring_url.url' => 'URL Portal Monitoring harus berupa alamat http:// atau https:// yang valid.',
        ];
    }
}
