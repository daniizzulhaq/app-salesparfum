<?php

namespace App\Http\Controllers\Sales;

use App\Actions\Sales\CreateSaleAction;
use App\Actions\Sales\UpdateSaleAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\FilterSalesRequest;
use App\Http\Requests\Sales\SaveSaleRequest;
use App\Models\Sale;
use App\Services\SaleFormData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(FilterSalesRequest $request): View
    {
        $this->authorize('viewAny', Sale::class);

        $filters = $request->safe(['from', 'to', 'payment_method']);

        return view('sales.index', [
            'filters' => array_filter($filters),
            'sales' => Sale::query()
                ->forUser($request->user())
                ->filter($filters)
                ->with('items')
                ->latest('sold_at')
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(Request $request, SaleFormData $form): View
    {
        $this->authorize('create', Sale::class);

        $catalog = $form->catalog();

        return view('sales.create', [
            'catalog' => $catalog,
            'cart' => $form->cart($catalog, oldItems: $request->old('items')),
            'token' => $request->old('token', (string) Str::uuid()),
        ]);
    }

    public function store(SaveSaleRequest $request, CreateSaleAction $createSale): RedirectResponse
    {
        $this->authorize('create', Sale::class);

        // Sinyal putus lalu dikirim ulang: formulir yang sama tidak dicatat dua kali.
        $key = "sale-token:{$request->user()->id}:{$request->string('token')->limit(64, '')}";
        $saleId = $request->filled('token') ? Cache::get($key) : null;

        if (! $saleId) {
            $saleId = $createSale->handle($request->user(), $request->validated())->id;
            Cache::put($key, $saleId, now()->addDay());
        }

        return redirect()->route('sales.success', $saleId);
    }

    public function success(Sale $sale): View
    {
        $this->authorize('view', $sale);

        return view('sales.success', ['sale' => $sale->load('items')]);
    }

    public function show(Sale $sale): View
    {
        $this->authorize('view', $sale);

        return view('sales.show', ['sale' => $sale->load(['items', 'user'])]);
    }

    public function edit(Request $request, Sale $sale, SaleFormData $form): View
    {
        $this->authorize('update', $sale);

        $catalog = $form->catalog();

        return view('sales.edit', [
            'sale' => $sale->load('items'),
            'catalog' => $catalog,
            'cart' => $form->cart($catalog, $sale, $request->old('items')),
        ]);
    }

    public function update(SaveSaleRequest $request, Sale $sale, UpdateSaleAction $updateSale): RedirectResponse
    {
        $this->authorize('update', $sale);

        $updateSale->handle($sale, $request->validated());

        return redirect()->route('sales.history.show', $sale)->with('toast', 'Disimpan');
    }

    public function destroy(Sale $sale): RedirectResponse
    {
        $this->authorize('delete', $sale);

        $sale->delete();

        return redirect()->route('sales.history')->with('toast', 'Dihapus');
    }
}
