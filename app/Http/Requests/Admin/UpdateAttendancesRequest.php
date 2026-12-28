<?php

namespace App\Http\Requests\Admin;

use App\Models\IncentiveScheme;
use App\Support\Percent;
use App\Support\Rupiah;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAttendancesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->input('days'))) {
            $this->merge(['days' => array_map(fn (mixed $day): mixed => is_array($day) ? [
                ...$day,
                'meal' => Rupiah::parse($day['meal'] ?? null),
                'fuel' => Rupiah::parse($day['fuel'] ?? null),
            ] : $day, $this->input('days'))]);
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'days' => ['required', 'array', 'max:31'],
            'days.*' => ['array'],
            'days.*.rate' => ['nullable', 'string', Percent::RULE],
            'days.*.meal' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'days.*.fuel' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'days.*.products' => ['nullable', 'integer', 'min:0', 'max:'.IncentiveScheme::latestScheme()->product_max],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'days.*.rate.regex' => 'Isi rate dengan angka 0 sampai 100, contoh 2,5.',
            'days.*.products.max' => 'Maksimal :max produk per hari.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['days.*.rate' => 'rate', 'days.*.meal' => 'uang makan', 'days.*.fuel' => 'uang bensin', 'days.*.products' => 'produk'];
    }

    /** @return array<int, array{rate_bp: int|null, meal_amount: int|null, fuel_amount: int|null, product_count: int}> Kunci: id hari masuk. */
    public function days(): array
    {
        $number = fn (mixed $value): ?int => $value === null || $value === '' ? null : (int) $value;

        return array_map(fn (array $day): array => [
            'rate_bp' => ($day['rate'] ?? null) === null ? null : Percent::toBasisPoints($day['rate']),
            'meal_amount' => $number($day['meal'] ?? null),
            'fuel_amount' => $number($day['fuel'] ?? null),
            'product_count' => (int) ($day['products'] ?? 0),
        ], $this->validated('days'));
    }
}
