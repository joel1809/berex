<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CustomerType;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Arrival;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockBatch;
use App\Services\SalesReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(SalesReportService $report): View
    {
        $salesByMonth = collect(range(5, 0))->map(function (int $monthsAgo) use ($report): array {
            $month = now()->startOfMonth()->subMonths($monthsAgo);
            $end = $month->copy()->endOfMonth();

            return [
                'label' => ucfirst($month->translatedFormat('M Y')),
                'total' => $report->revenue($month, $end),
                'profit' => $report->grossProfit($month, $end),
            ];
        });

        $ordersByStatus = Order::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $customersByType = Customer::query()
            ->selectRaw('type, count(*) as aggregate')
            ->groupBy('type')
            ->pluck('aggregate', 'type');

        $monthStart = now()->startOfMonth();
        $yearStart = now()->startOfYear();

        return view('admin.dashboard', [
            'stats' => [
                'products' => Product::query()->active()->count(),
                'lowStock' => Product::query()->active()->lowStock()->count(),
                'expiringBatches' => StockBatch::query()->expiringWithin(StockBatch::EXPIRY_WARNING_DAYS)->count(),
                'pendingOrders' => $ordersByStatus[OrderStatus::Pending->value] ?? 0,
                'monthSales' => $salesByMonth->last()['total'],
                'monthProfit' => $salesByMonth->last()['profit'],
                'monthCollected' => $report->collected($monthStart, now()),
                'yearSales' => $report->revenue($yearStart, now()),
                'yearProfit' => $report->grossProfit($yearStart, now()),
                'yearCollected' => $report->collected($yearStart, now()),
                'outstanding' => $report->outstanding(),
                'openArrivals' => Arrival::query()->open()->count(),
                'customers' => (int) $customersByType->sum(),
                'customersByType' => collect(CustomerType::cases())
                    ->map(function (CustomerType $type) use ($customersByType): string {
                        $count = (int) ($customersByType[$type->value] ?? 0);

                        return $count.' '.mb_strtolower($count > 1 ? $type->pluralLabel() : $type->label());
                    })
                    ->implode(' · '),
            ],
            'salesByMonth' => $salesByMonth,
            'ordersByStatus' => collect(OrderStatus::cases())->map(fn (OrderStatus $status): array => [
                'label' => $status->label(),
                'count' => (int) ($ordersByStatus[$status->value] ?? 0),
            ]),
            'debtors' => $report->debtors(),
            'lowStockProducts' => Product::query()->active()->lowStock()->withSellableQuantity()->orderBy('sellable_quantity')->limit(6)->get(),
            'expiringBatches' => StockBatch::query()->with('product')->expiringWithin(StockBatch::EXPIRY_WARNING_DAYS)->orderBy('expires_at')->limit(6)->get(),
            'recentOrders' => Order::query()->with(['customer', 'contact'])->withSum('payments', 'amount')->latest('ordered_at')->latest('id')->limit(8)->get(),
        ]);
    }
}
