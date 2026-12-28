<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetEmployeePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['new_password' => ['required', 'string', Password::min(8), 'max:72']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['new_password' => 'password baru'];
    }
}
