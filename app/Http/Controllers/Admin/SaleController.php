<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Sales\UpdateSaleAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\FilterSalesRequest;
use App\Http\Requests\Sales\SaveSaleRequest;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleFormData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(FilterSalesRequest $request): View
    {
        $this->authorize('viewReports', Sale::class);

        $filters = $request->filters();
        $query = Sale::query()->filter($filters);

        return view('admin.sales.index', [
            'filters' => $filters,
            'total' => (int) $query->clone()->sum('total'),
            'sales' => $query->with(['items', 'user'])->latest('sold_at')->latest('id')->paginate(25)->withQueryString(),
            'employees' => User::query()->karyawan()->orderBy('name')->pluck('name', 'id'),
            'products' => Product::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function show(Sale $sale): View
    {
        $this->authorize('view', $sale);

        return view('admin.sales.show', ['sale' => $sale->load(['items', 'user'])]);
    }

    public function edit(Request $request, Sale $sale, SaleFormData $form): View
    {
        $this->authorize('update', $sale);

        $catalog = $form->catalog();

        return view('admin.sales.edit', [
            'sale' => $sale->load(['items', 'user']),
            'catalog' => $catalog,
            'cart' => $form->cart($catalog, $sale, $request->old('items')),
        ]);
    }

    public function update(SaveSaleRequest $request, Sale $sale, UpdateSaleAction $updateSale): RedirectResponse
    {
        $this->authorize('update', $sale);

        $updateSale->handle($sale, $request->validated());

        return redirect()->route('admin.sales.show', $sale)->with('toast', 'Disimpan');
    }

    public function destroy(Sale $sale): RedirectResponse
    {
        $this->authorize('delete', $sale);

        $sale->delete();

        return redirect()->route('admin.sales.index')->with('toast', 'Dihapus');
    }
}
