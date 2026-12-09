<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StockAlertNotification extends Notification
{
    use Queueable;

    public const LOW_STOCK = 'low';

    public const OUT_OF_STOCK = 'out';

    /**
     * @param  self::LOW_STOCK|self::OUT_OF_STOCK  $level
     */
    public function __construct(public Product $product, public string $level) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $company = config('berex.company.name');
        $quantity = number_format($this->product->stock_quantity, 0, ',', ' ');

        $message = (new MailMessage)
            ->greeting('Bonjour '.$notifiable->name.',')
            ->salutation("Cordialement,\nL'équipe {$company}");

        if ($this->level === self::OUT_OF_STOCK) {
            return $message
                ->error()
                ->subject("Rupture de stock : {$this->product->name}")
                ->line("Le produit **{$this->product->name}** ({$this->product->reference}) est en **rupture de stock**.")
                ->line('Plus aucune vente ne peut être validée pour ce produit tant qu\'un nouvel arrivage n\'est pas réceptionné.')
                ->action('Voir le produit', route('admin.products.show', $this->product));
        }

        return $message
            ->subject("Stock faible : {$this->product->name} ({$quantity} {$this->product->unit})")
            ->line("Le stock du produit **{$this->product->name}** ({$this->product->reference}) vient de passer sous le seuil d'alerte.")
            ->line("Stock restant : **{$quantity} {$this->product->unit}** (seuil : {$this->product->alert_threshold}).")
            ->line('Pensez à passer une nouvelle commande fournisseur.')
            ->action('Voir le produit', route('admin.products.show', $this->product));
    }
}
