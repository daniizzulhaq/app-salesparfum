<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class SaveTargetsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->input('amounts'))) {
            $this->merge(['amounts' => array_map(Rupiah::parse(...), $this->input('amounts'))]);
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'month' => ['required', 'date_format:Y-m'],
            'amounts' => ['required', 'array'],
            'amounts.*' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['amounts.*' => 'target'];
    }

    public function month(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m', $this->validated('month'));
    }

    /** @return array<int, int|string|null> Hanya id yang benar-benar karyawan. */
    public function amounts(): array
    {
        return array_intersect_key($this->validated('amounts'), User::query()->karyawan()->pluck('id', 'id')->all());
    }
}
