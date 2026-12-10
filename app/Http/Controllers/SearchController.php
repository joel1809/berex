<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * Results for the Ctrl + K palette: products, orders and customers.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q'));

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $products = Product::query()
            ->search($term)
            ->limit(6)
            ->get()
            ->map(fn (Product $product): array => [
                'type' => 'Produit',
                'title' => $product->name,
                'sub' => $product->reference.' · '.$product->quantityLabel($product->stock_quantity),
                'icon' => 'bi-capsule',
                'url' => route('admin.products.show', $product),
            ]);

        $orders = Order::query()
            ->with('customer')
            ->search($term)
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (Order $order): array => [
                'type' => 'Commande',
                'title' => $order->reference,
                'sub' => $order->customer->name.' · '.$order->status->label(),
                'icon' => 'bi-receipt',
                'url' => route('admin.orders.show', $order),
            ]);

        $customers = Customer::query()
            ->search($term)
            ->limit(6)
            ->get()
            ->map(fn (Customer $customer): array => [
                'type' => $customer->type->label(),
                'title' => $customer->name,
                'sub' => collect([$customer->city, $customer->phone])->filter()->implode(' · '),
                'icon' => $customer->type->icon(),
                'url' => route('admin.customers.show', $customer),
            ]);

        return response()->json($products->concat($orders)->concat($customers)->values());
    }
}
