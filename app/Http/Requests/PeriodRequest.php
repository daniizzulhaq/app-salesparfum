<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Filter periode untuk dashboard dan laporan. */
class PeriodRequest extends FormRequest
{
    private const MAX_DAYS = 366;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'period' => ['nullable', Rule::in(array_keys(Period::OPTIONS))],
            'from' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:from'],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Karyawan->value)],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || $this->input('period') !== 'custom') {
                return;
            }

            if (CarbonImmutable::parse($this->input('from'))->diffInDays(CarbonImmutable::parse($this->input('to'))) >= self::MAX_DAYS) {
                $validator->errors()->add('to', 'Periode paling lama '.self::MAX_DAYS.' hari.');
            }
        }];
    }

    public function period(string $default = 'today'): Period
    {
        return Period::make($this->validated('period') ?? $default, $this->validated('from'), $this->validated('to'));
    }

    public function employeeId(): ?int
    {
        return $this->validated('user_id') === null ? null : (int) $this->validated('user_id');
    }

    /** Kembali ke halaman yang sama tanpa query, supaya filter yang salah tidak berulang terus. */
    protected function getRedirectUrl(): string
    {
        return $this->routeIs('admin.reports.*') ? route('admin.reports.index') : $this->url();
    }
}
