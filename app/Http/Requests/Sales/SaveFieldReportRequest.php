<?php

namespace App\Http\Requests\Sales;

use App\Models\Store;
use App\Support\FieldProducts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveFieldReportRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->has('visits')) {
            $this->merge(['visits' => []]);
        }
        if ($this->input('intent') === 'save' && is_array($this->input('visits'))) {
            $this->merge(['visits' => array_values(array_filter($this->input('visits'), function ($visit): bool {
                if (! is_array($visit) || filled($visit['store_name'] ?? null) || filled($visit['note_no'] ?? null)) {
                    return true;
                }
                if (! is_array($visit['lines'] ?? [])) {
                    return true;
                }
                foreach ($visit['lines'] ?? [] as $line) {
                    if (! is_array($line)) {
                        return true;
                    }
                    foreach (array_diff_key($line, ['unit_price' => true]) as $value) {
                        if (! in_array($value, [null, '', 0, '0'], true)) {
                            return true;
                        }
                    }
                }

                return false;
            }))]);
        }
        if (is_array($this->input('visits'))) {
            $visits = $this->input('visits');
            $codes = collect($visits)->filter(fn ($visit) => is_array($visit) && is_string($visit['note_no'] ?? null))
                ->map(fn ($visit) => mb_strtoupper(trim($visit['note_no'])))->filter()->all();
            $stores = Store::query()->where('is_active', true)->whereIn('note_no', $codes)->get()->keyBy('note_no');
            foreach ($visits as &$visit) {
                if (! is_array($visit)) {
                    continue;
                }
                if (is_string($visit['store_name'] ?? null)) {
                    $visit['store_name'] = mb_strtoupper(trim($visit['store_name']));
                }
                if (! isset($visit['note_no']) || is_string($visit['note_no'])) {
                    $visit['note_no'] = mb_strtoupper(trim($visit['note_no'] ?? '')) ?: '00';
                    if ($store = $stores->get($visit['note_no'])) {
                        $visit['store_name'] = $store->name;
                        $visit['store_id'] = $store->id;
                    }
                }
            }
            unset($visit);
            $this->merge(['visits' => $visits]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()->isKaryawan();
    }

    public function rules(): array
    {
        $rules = [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today',
                Rule::unique('field_reports', 'report_date')->where('user_id', $this->user()->id)->ignore($this->route('fieldReport')?->id)],
            'intent' => ['required', Rule::in(['save', 'submit'])],
            'memo' => ['nullable', 'string', 'max:2000'],
            'stocks' => ['required', 'array:'.implode(',', array_keys(FieldProducts::TYPES))],
            'visits' => ['present', 'array', 'max:'.FieldProducts::MAX_VISITS],
            'visits.*' => ['array:store_name,note_no,visit_type,store_id,lines'],
            'visits.*.store_id' => ['nullable', 'integer', Rule::exists('stores', 'id')],
            'visits.*.visit_type' => ['sometimes', 'required', Rule::in(['existing', 'new'])],
            'visits.*.store_name' => ['required', 'string', 'max:160'],
            'visits.*.note_no' => ['nullable', 'string', 'max:80'],
            'visits.*.lines' => ['required', 'array:'.implode(',', array_keys(FieldProducts::TYPES))],
        ];
        foreach (FieldProducts::TYPES as $code => $type) {
            $rules["stocks.$code"] = ['required', 'array:initial,full_return,empty_return,extra,cash_qty'];
            foreach (['initial', 'full_return', 'extra', 'cash_qty'] as $key) {
                $rules["stocks.$code.$key"] = ['required', 'integer', 'min:0', 'max:100000'];
            }
            $rules["stocks.$code.empty_return"] = ['nullable', 'integer', 'in:0'];
            $rules["visits.*.lines.$code"] = ['required', 'array:store_qty,sold,drop,bonus,refill,unit_price'];
            $limits = FieldProducts::PRICE_LIMITS[$code];
            $rules["visits.*.lines.$code.unit_price"] = ['sometimes', 'required', 'integer', 'between:'.$limits['min'].','.$limits['max']];
            foreach (FieldProducts::visitFields($code) as $key) {
                $rules["visits.*.lines.$code.$key"] = ['required', 'integer', 'min:0', 'max:100000'];
            }
            $unused = $code === 'R8' ? 'refill' : 'bonus';
            $rules["visits.*.lines.$code.$unused"] = ['nullable', 'integer', 'in:0'];
        }

        return $rules;
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            foreach ($this->input('visits', []) as $index => $visit) {
                if ($visit['note_no'] !== '00' && ! Store::query()->where('is_active', true)->where('note_no', $visit['note_no'])->exists()) {
                    $validator->errors()->add("visits.$index.note_no", 'Kunjungan '.($index + 1).': kode nota tidak ditemukan atau toko nonaktif. Gunakan kode 00 dan isi nama toko jika belum terdaftar.');
                }
                foreach (FieldProducts::TYPES as $code => $type) {
                    if (($visit['visit_type'] ?? 'existing') === 'new') {
                        foreach (['store_qty', 'sold'] as $key) {
                            if ((int) $visit['lines'][$code][$key] !== 0) {
                                $validator->errors()->add("visits.$index.lines.$code.$key", 'Kunjungan '.($index + 1).": toko baru belum memiliki titipan sebelumnya atau barang laku $code. Isi jumlah titipan pada Drop toko.");
                            }
                        }
                    }
                    if ($visit['lines'][$code]['sold'] > $visit['lines'][$code]['store_qty']) {
                        $validator->errors()->add("visits.$index.lines.$code.sold", 'Kunjungan '.($index + 1).": jumlah laku $code tidak boleh melebihi stok toko.");
                    }
                }
            }
        }];
    }

    public function messages(): array
    {
        return ['visits.*.lines.R8.unit_price.between' => 'Harga titip R8 harus Rp7.000 sampai Rp8.000.',
            'visits.*.lines.SP20.unit_price.between' => 'Harga titip SP20 harus Rp12.000 sampai Rp15.000.',
            'visits.*.lines.SP30.unit_price.between' => 'Harga titip SP30 harus Rp20.000 sampai Rp22.000.',
            'date.unique' => 'Sudah ada laporan untuk tanggal ini. Buka laporan tersebut untuk melanjutkan.',
            'visits.max' => 'Satu laporan harian maksimal '.FieldProducts::MAX_VISITS.' kunjungan toko.',
            'visits.*.lines.SP20.bonus.in' => 'Bonus hanya berlaku untuk R8. SP20 tidak memiliki bonus.',
            'visits.*.lines.SP30.bonus.in' => 'Bonus hanya berlaku untuk R8. SP30 tidak memiliki bonus.',
            'visits.*.lines.R8.refill.in' => 'R8 tidak memiliki refill. Refill hanya untuk SP20 dan SP30.',
            'stocks.*.empty_return.in' => 'Botol kosong dihitung otomatis dari refill SP20/SP30. R8 tidak memakai botol kosong.',
            'visits.*.store_name.required' => 'Isi nama toko pada setiap kunjungan atau hapus kunjungan yang kosong.'];
    }
}
