<?php

namespace App\Http\Requests\Sales;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterSalesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('from') ? ['after_or_equal:from'] : [])],
            'user_id' => ['nullable', 'integer'],
            'product_id' => ['nullable', 'integer'],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
        ];
    }

    /** @return array<string, mixed> Hanya filter yang diisi. */
    public function filters(): array
    {
        return array_filter($this->validated(), fn (mixed $value): bool => $value !== null);
    }

    protected function getRedirectUrl(): string
    {
        return $this->url();
    }
}
