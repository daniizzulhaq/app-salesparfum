<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isSuperAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? mb_strtoupper(trim($this->input('name'))) : $this->input('name'),
            'note_no' => is_string($this->input('note_no')) ? mb_strtoupper(trim($this->input('note_no'))) : $this->input('note_no'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'note_no' => ['nullable', 'string', 'max:80', 'not_in:00', Rule::unique('stores', 'note_no')->ignore($this->route('store'))],
            'address' => ['required', 'string', 'max:500'],
            'village' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['note_no.unique' => 'Kode nota sudah dipakai toko lain.', 'note_no.not_in' => 'Kode 00 khusus toko yang belum terdaftar. Isi kode nota resmi atau kosongkan dahulu.'];
    }

    public function attributes(): array
    {
        return ['name' => 'nama toko', 'note_no' => 'kode nota', 'address' => 'alamat', 'village' => 'kelurahan/desa', 'district' => 'kecamatan', 'city' => 'kota/kabupaten'];
    }
}
