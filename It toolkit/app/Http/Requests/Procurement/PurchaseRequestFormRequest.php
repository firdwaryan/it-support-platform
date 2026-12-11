<?php

namespace App\Http\Requests\Procurement;

use App\Models\PurchaseRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseRequestFormRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', Rule::in(array_keys(PurchaseRequest::CATEGORIES))],
            'priority' => ['required', 'string', Rule::in(array_keys(PurchaseRequest::PRIORITIES))],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'needed_by' => ['nullable', 'date'],
            'justification' => ['required', 'string', 'max:3000'],
            'payment_method' => ['nullable', 'string', Rule::in(array_keys(PurchaseRequest::PAYMENT_METHODS))],
            'other_fees' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'discount_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'submit_action' => ['nullable', 'string', Rule::in(['draft', 'submit'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_name' => ['required', 'string', 'max:160'],
            'items.*.specification' => ['nullable', 'string', 'max:255'],
            'items.*.platform_name' => ['nullable', 'string', 'max:80'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.estimated_unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'items.*.shipping_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul pengadaan wajib diisi.',
            'justification.required' => 'Alasan kebutuhan pengadaan wajib diisi.',
            'items.required' => 'Minimal harus ada 1 item barang atau jasa.',
            'items.min' => 'Minimal harus ada 1 item barang atau jasa.',
            'items.*.item_name.required' => 'Nama item wajib diisi pada setiap baris.',
            'items.*.quantity.min' => 'Jumlah item minimal 1.',
            'items.*.estimated_unit_price.required' => 'Estimasi harga satuan wajib diisi (boleh 0 bila belum diketahui).',
        ];
    }
}
