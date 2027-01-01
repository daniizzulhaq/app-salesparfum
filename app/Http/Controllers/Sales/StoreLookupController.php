<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Services\StoreLedger;
use Illuminate\Http\Request;

class StoreLookupController extends Controller
{
    public function __invoke(Request $request, StoreLedger $ledger)
    {
        $data = $request->validate([
            'note_no' => ['required_without:q', 'nullable', 'string', 'max:80'],
            'q' => ['required_without:note_no', 'nullable', 'string', 'max:160'],
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $code = mb_strtoupper(trim($data['note_no'] ?? $data['q'] ?? ''));
        $store = $code === '00' ? null : Store::query()->where('is_active', true)->where('note_no', $code)->first();
        $matches = isset($data['q']) && $code !== '00'
            ? Store::query()->where('is_active', true)
                ->where(fn ($q) => $q->where('note_no', 'like', $code.'%')->orWhere('name', 'like', '%'.$code.'%'))
                ->orderByRaw('CASE WHEN note_no = ? THEN 0 ELSE 1 END', [$code])->orderBy('name')->limit(10)->get()
            : collect($store ? [$store] : []);
        if ($store && ! $matches->contains('id', $store->id)) {
            $matches->prepend($store);
        }
        $stocks = $matches->isEmpty() ? [] : $ledger->rows((int) substr($data['date'] ?? today()->toDateString(), 0, 4), asOf: $data['date'] ?? today()->toDateString(), storeIds: $matches->pluck('id')->all());
        $serialize = fn (Store $item) => [
            ...$item->only(['id', 'note_no', 'name', 'address', 'village', 'district', 'city']),
            'stocks' => $stocks[$item->id]['stock'], 'stock_known' => $stocks[$item->id]['stock_known'],
        ];

        return response()->json(['store' => $store ? $serialize($store) : null, 'stores' => $matches->map($serialize)->values()])->header('Cache-Control', 'private, no-store');
    }
}
