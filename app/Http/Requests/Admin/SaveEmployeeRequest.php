<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => is_string($this->input('username')) ? Str::lower(trim($this->input('username'))) : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users')->ignore($this->route('employee'))],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9][0-9 \-]{7,18}$/'],
            'is_active' => ['required', 'boolean'],
            // Saat mengubah data, password diganti lewat formulir reset yang terpisah.
            ...($this->route('employee') ? [] : ['password' => ['required', 'string', Password::min(8), 'max:72']]),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'username.regex' => 'Username hanya boleh huruf kecil, angka, titik, garis bawah, atau strip, tanpa spasi.',
            'phone.regex' => 'Nomor WA hanya berisi angka, contoh 081234567890.',
        ];
    }
}
