<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Notifications\StockAlertNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * E-mails the staff when the sellable stock of a product (expired lots left out) reaches its alert threshold or runs out.
 *
 * Stock changes are collected during the database transaction and compared once it is committed,
 * so a sale spread over several lots sends a single e-mail describing the final level.
 */
class StockAlertService
{
    /**
     * Sellable quantity of each product before the first change of the current operation.
     *
     * @var array<int, int>
     */
    private array $quantitiesBefore = [];

    public function checkThresholdCrossed(Product $product, int $previousQuantity): void
    {
        $this->quantitiesBefore[$product->id] ??= $previousQuantity;

        DB::afterCommit(fn () => $this->sendPendingAlerts());
    }

    public function sendPendingAlerts(): void
    {
        $quantitiesBefore = $this->quantitiesBefore;
        $this->quantitiesBefore = [];

        foreach ($quantitiesBefore as $productId => $previousQuantity) {
            $product = Product::query()->withSellableQuantity()->find($productId);
            $level = $product ? $this->crossedLevel($product, $previousQuantity) : null;

            if ($level !== null) {
                $this->notifyStaff($product, $level);
            }
        }
    }

    /**
     * @return 'out'|'low'|null
     */
    public function crossedLevel(Product $product, int $previousQuantity): ?string
    {
        $quantity = $product->sellableQuantity();

        return match (true) {
            $quantity === 0 && $previousQuantity > 0 => StockAlertNotification::OUT_OF_STOCK,
            $quantity > 0 && $quantity <= $product->alert_threshold && $previousQuantity > $product->alert_threshold => StockAlertNotification::LOW_STOCK,
            default => null,
        };
    }

    /**
     * A mail server failure must never cancel a sale or a reception that is already saved.
     */
    private function notifyStaff(Product $product, string $level): void
    {
        try {
            Notification::send(
                User::query()->where('is_active', true)->get(),
                new StockAlertNotification($product, $level),
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
