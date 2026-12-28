<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AddAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['date.before_or_equal' => 'Tanggal masuk tidak boleh setelah hari ini.'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['date' => 'tanggal'];
    }
}
