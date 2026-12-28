<?php

namespace App\Providers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockBatch;
use App\Services\StockAlertService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(StockAlertService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Route::resourceVerbs(['create' => 'nouveau', 'edit' => 'modifier']);

        Blade::directive('money', fn (string $expression): string => "<?php echo e(\App\Support\Money::format({$expression})); ?>");

        View::composer('components.layouts.app', function (ViewInstance $view): void {
            if (auth()->check()) {
                $this->shareAlerts($view);
            }
        });
    }

    private function shareAlerts(ViewInstance $view): void
    {
        $pendingOrders = Order::query()->where('status', OrderStatus::Pending)->count();
        $lowStock = Product::query()->active()->lowStock()->count();
        $expiring = StockBatch::query()->expiringWithin(StockBatch::EXPIRY_WARNING_DAYS)->count();

        $alerts = array_values(array_filter([
            $pendingOrders ? ['icon' => 'bi-cart3', 'title' => "{$pendingOrders} commande(s) en attente", 'text' => 'À valider et préparer', 'url' => route('admin.orders.index', ['status' => OrderStatus::Pending->value])] : null,
            $lowStock ? ['icon' => 'bi-exclamation-triangle', 'title' => "{$lowStock} produit(s) en stock faible", 'text' => 'Sous le seuil d\'alerte', 'url' => route('admin.products.index', ['stock' => 'low', 'status' => 'active'])] : null,
            $expiring ? ['icon' => 'bi-hourglass-split', 'title' => "{$expiring} lot(s) proches de la péremption", 'text' => 'Dans les '.StockBatch::EXPIRY_WARNING_DAYS.' jours ou déjà périmés', 'url' => route('admin.stock.batches', ['expiry' => 'watch'])] : null,
        ]));

        $view->with([
            'headerAlerts' => $alerts,
            'pendingOrdersCount' => $pendingOrders,
            'stockAlertCount' => $expiring,
        ]);
    }
}
