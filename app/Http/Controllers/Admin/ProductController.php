<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Products\SaveProductAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveProductRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Product::class);

        return view('admin.products.index', [
            'products' => Product::query()->with('variants')->orderByDesc('is_active')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('admin.products.form', ['product' => new Product(['is_active' => true]), 'hasBeenSold' => false]);
    }

    public function store(SaveProductRequest $request, SaveProductAction $saveProduct): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $saveProduct->handle(new Product, $request->validated());

        return redirect()->route('admin.products.index')->with('toast', 'Disimpan');
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return view('admin.products.form', ['product' => $product->load('variants'), 'hasBeenSold' => $product->hasBeenSold()]);
    }

    public function update(SaveProductRequest $request, Product $product, SaveProductAction $saveProduct): RedirectResponse
    {
        $this->authorize('update', $product);

        $saveProduct->handle($product, $request->validated());

        return redirect()->route('admin.products.index')->with('toast', 'Disimpan');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        if ($product->hasBeenSold()) {
            return back()->with(['toast' => 'Parfum yang pernah terjual hanya bisa dinonaktifkan', 'toast_type' => 'error']);
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('toast', 'Dihapus');
    }
}
