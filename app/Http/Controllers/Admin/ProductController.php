<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->with('category')
            ->withSellableQuantity()
            ->search($request->query('q'))
            ->when($request->query('category'), fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->when(ProductType::tryFrom((string) $request->query('type')), fn ($query, $type) => $query->where('type', $type))
            ->when($request->query('stock') === 'low', fn ($query) => $query->lowStock())
            ->when($request->query('stock') === 'out', fn ($query) => $query->outOfStock())
            ->when($request->query('status') === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($request->query('status') === 'active', fn ($query) => $query->active())
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::query()->orderBy('name')->get(),
            'stats' => [
                'total' => Product::query()->count(),
                'low' => Product::query()->active()->lowStock()->whereHas('batches', fn ($batches) => $batches->sellable())->count(),
                'out' => Product::query()->active()->outOfStock()->count(),
                'inactive' => Product::query()->where('is_active', false)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'alert_threshold' => config('berex.default_alert_threshold'), 'unit' => 'boîte']),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = Product::create($request->validated());

        return redirect()->route('admin.products.show', $product)->with('success', 'Produit créé. Enregistrez une réception pour l\'approvisionner.');
    }

    public function show(Product $product): View
    {
        $product->load('category')->loadSum(['batches as sellable_quantity' => fn ($batches) => $batches->sellable()], 'quantity');

        return view('admin.products.show', [
            'product' => $product,
            'batches' => $product->batches()->with(['supplier', 'arrival'])->available()->fefo()->get(),
            'movements' => $product->movements()->with(['batch.arrival', 'user', 'order'])->latest()->paginate(15),
            'suppliers' => Supplier::query()->orderBy('name')->get(),
        ]);
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        return redirect()->route('admin.products.show', $product)->with('success', 'Produit mis à jour.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->batches()->exists() || $product->movements()->exists() || $product->orderItems()->exists()) {
            $product->update(['is_active' => false]);

            return redirect()->route('admin.products.index')->with('success', 'Ce produit a un historique de stock ou figure sur des commandes : il a été désactivé au lieu d\'être supprimé.');
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Produit supprimé.');
    }
}
