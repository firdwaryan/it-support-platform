<?php

namespace App\Http\Requests\Procurement;

use App\Models\PurchaseRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchasingUpdateRequest extends FormRequest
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
            'status' => [
                'required',
                'string',
                Rule::in([
                    PurchaseRequest::STATUS_ORDERED,
                    PurchaseRequest::STATUS_RECEIVED,
                    PurchaseRequest::STATUS_COMPLETED,
                ]),
            ],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'vendor_name' => ['required_without:supplier_id', 'nullable', 'string', 'max:150'],
            'vendor_contact' => ['nullable', 'string', 'max:120'],
            'po_number' => ['nullable', 'string', 'max:60'],
            'actual_total' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'ordered_at' => ['nullable', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'received_at' => ['nullable', 'date'],
            'purchasing_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'vendor_name.required' => 'Nama vendor / penyedia wajib diisi untuk proses pembelian.',
            'status.in' => 'Status proses purchasing tidak valid.',
        ];
    }
}
