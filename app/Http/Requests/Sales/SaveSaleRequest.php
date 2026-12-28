<?php

namespace App\Http\Requests\Sales;

use App\Enums\PaymentMethod;
use App\Support\Rupiah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Dipakai untuk mencatat dan mengubah penjualan. Harga tidak pernah diterima dari browser. */
class SaveSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['discount' => Rupiah::parse($this->input('discount'))]);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'max:50'],
            'items.*.product_variant_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:999'],
            'discount' => ['nullable', 'integer', 'min:0'],
            'buyer_name' => ['nullable', 'string', 'max:255'],
            'buyer_phone' => ['nullable', 'string', 'regex:/^\+?[0-9][0-9 \-]{7,18}$/'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'items.required' => 'Pilih minimal satu parfum.',
            'payment_method.required' => 'Pilih metode bayar.',
            'buyer_phone.regex' => 'Nomor WA hanya berisi angka, contoh 081234567890.',
        ];
    }
}
