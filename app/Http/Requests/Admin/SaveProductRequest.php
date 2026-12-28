<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductCategory;
use App\Support\Rupiah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $variants = collect(is_array($this->input('variants')) ? $this->input('variants') : [])
            ->filter(fn ($variant): bool => is_array($variant))
            ->map(fn (array $variant): array => [
                ...$variant,
                'price' => Rupiah::parse($variant['price'] ?? null),
                'cash_price' => isset($variant['cash_price']) ? Rupiah::parse($variant['cash_price']) : null,
                'is_active' => filter_var($variant['is_active'] ?? false, FILTER_VALIDATE_BOOL),
            ])
            ->values()
            ->all();

        $this->merge(['variants' => $variants, 'is_active' => $this->boolean('is_active')]);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('products')->ignore($this->route('product'))],
            'category' => ['required', Rule::enum(ProductCategory::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'variants' => ['required', 'array', 'max:20'],
            'variants.*.size_ml' => ['required', 'integer', 'min:1', 'max:5000', 'distinct'],
            'variants.*.price' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'variants.*.cash_price' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'variants.*.is_active' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'variants.required' => 'Tambahkan minimal satu ukuran.',
            'variants.*.size_ml.distinct' => 'Ukuran ini sudah ada di daftar.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'nama parfum', 'variants.*.size_ml' => 'ukuran', 'variants.*.price' => 'harga'];
    }
}
