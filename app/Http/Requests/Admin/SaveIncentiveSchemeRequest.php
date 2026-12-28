<?php

namespace App\Http\Requests\Admin;

use App\Models\IncentiveScheme;
use App\Support\Percent;
use App\Support\Rupiah;
use Illuminate\Foundation\Http\FormRequest;

class SaveIncentiveSchemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Baris tingkat yang batas omzetnya kosong dianggap dihapus. */
    protected function prepareForValidation(): void
    {
        $tiers = collect(is_array($this->input('tiers')) ? $this->input('tiers') : [])
            ->filter(fn (mixed $tier): bool => is_array($tier) && filled($tier['min'] ?? null))
            ->map(fn (array $tier): array => [
                'min' => Rupiah::parse($tier['min']),
                'rate' => $tier['rate'] ?? null,
                'meal' => Rupiah::parse($tier['meal'] ?? null),
            ]);

        $this->merge([
            'tiers' => $tiers->all(),
            'fuel_amount' => Rupiah::parse($this->input('fuel_amount')),
            'product_amount' => Rupiah::parse($this->input('product_amount')),
        ]);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'effective_from' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.IncentiveScheme::latestScheme()->effective_from],
            'tiers' => ['required', 'array', 'max:12'],
            'tiers.*.min' => ['required', 'integer', 'min:0', 'max:1000000000', 'distinct'],
            'tiers.*.rate' => ['required', 'string', Percent::RULE],
            'tiers.*.meal' => ['required', 'integer', 'min:0', 'max:10000000'],
            'fuel_amount' => ['required', 'integer', 'min:0', 'max:10000000'],
            'product_amount' => ['required', 'integer', 'min:0', 'max:10000000'],
            'product_max' => ['required', 'integer', 'min:0', 'max:100'],
            'bonus' => ['required', 'string', Percent::RULE],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'effective_from.after_or_equal' => 'Aturan terakhir berlaku mulai '.IncentiveScheme::latestScheme()->effective_from.'. Pilih tanggal itu atau sesudahnya.',
            'tiers.required' => 'Isi minimal satu tingkat omzet.',
            'tiers.*.min.distinct' => 'Batas omzet ini sudah dipakai di baris lain.',
            'tiers.*.rate.regex' => 'Isi 0 sampai 100.',
            'bonus.regex' => 'Isi bonus dengan angka 0 sampai 100.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'effective_from' => 'tanggal berlaku', 'tiers.*.min' => 'batas omzet', 'tiers.*.rate' => 'rate', 'tiers.*.meal' => 'uang makan',
            'fuel_amount' => 'uang bensin', 'product_amount' => 'uang per produk', 'product_max' => 'maksimal produk', 'bonus' => 'bonus',
        ];
    }

    /** @return array<string, mixed> Kolom tabel incentive_schemes, tanpa tanggal berlaku. */
    public function schemeData(): array
    {
        return [
            ...$this->safe()->only(['fuel_amount', 'product_amount', 'product_max']),
            'bonus_bp' => Percent::toBasisPoints($this->validated('bonus')),
            'tiers' => collect($this->validated('tiers'))->map(fn (array $tier): array => [
                'min' => (int) $tier['min'],
                'rate_bp' => Percent::toBasisPoints($tier['rate']),
                'meal' => (int) $tier['meal'],
            ])->sortBy('min')->values()->all(),
        ];
    }
}
