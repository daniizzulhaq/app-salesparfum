<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveStoreRequest;
use App\Models\Store;
use App\Services\StoreLedger;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function index(Request $request, StoreLedger $ledger)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:160'], 'pending' => ['nullable', 'boolean'], 'year' => ['nullable', 'integer', 'between:2000,2100']]);
        $year = (int) ($filters['year'] ?? today()->year);
        $stores = Store::query()
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where(fn ($search) => $search->where('name', 'like', '%'.$q.'%')->orWhere('note_no', 'like', '%'.$q.'%')->orWhere('city', 'like', '%'.$q.'%')->orWhere('district', 'like', '%'.$q.'%')))
            ->when($request->boolean('pending'), fn ($query) => $query->whereNull('note_no'))
            ->orderByRaw('CASE WHEN note_no IS NULL THEN 0 ELSE 1 END')->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.stores.index', [
            'stores' => $stores, 'year' => $year,
            'ledger' => $stores->isEmpty() ? [] : $ledger->rows($year, storeIds: $stores->pluck('id')->all()),
            'pendingCount' => Store::query()->whereNull('note_no')->count(), 'filters' => $filters,
        ]);
    }

    public function create()
    {
        return view('admin.stores.form', ['store' => new Store]);
    }

    public function store(SaveStoreRequest $request)
    {
        Store::create($request->validated());

        return redirect()->route('admin.stores.index')->with('toast', 'Data toko disimpan dan tersedia untuk sales');
    }

    public function edit(Store $store)
    {
        return view('admin.stores.form', compact('store'));
    }

    public function update(SaveStoreRequest $request, Store $store)
    {
        $store->update($request->validated());

        return redirect()->route('admin.stores.index')->with('toast', 'Data toko diperbarui');
    }
}
