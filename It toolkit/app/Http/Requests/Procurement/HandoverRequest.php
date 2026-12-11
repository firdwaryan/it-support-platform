<?php

namespace App\Http\Requests\Procurement;

use App\Models\ProcurementHandover;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'purchase_request_id' => [
                'required',
                'integer',
                Rule::exists('tk_purchase_requests', 'id')->where(function ($query): void {
                    $query->whereIn('status', ProcurementHandover::ELIGIBLE_PR_STATUSES);
                }),
            ],
            'handover_date' => ['required', 'date'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'recipient_title' => ['nullable', 'string', 'max:120'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'items_summary' => ['required', 'string', 'max:3000'],
            'condition_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'purchase_request_id.required' => 'Pilih Purchase Request terkait terlebih dahulu.',
            'purchase_request_id.exists' => 'PR yang dipilih belum berstatus Proses PO, Barang Diterima, atau Selesai.',
            'handover_date.required' => 'Tanggal serah terima wajib diisi.',
            'recipient_name.required' => 'Nama penerima barang wajib diisi.',
            'items_summary.required' => 'Rincian barang yang diserahkan wajib diisi.',
        ];
    }
}
