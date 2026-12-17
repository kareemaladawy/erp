<?php

declare(strict_types=1);

namespace App\Notifications;

use App\DTOs\Inventory\StockItemData;
use App\Enums\QueueName;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowStockNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private const string CHANNEL_MAIL = 'mail';

    public function __construct(public readonly StockItemData $item)
    {
        $this->onQueue(QueueName::Mail->value);
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return [self::CHANNEL_MAIL];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Low stock: {$this->item->code}")
            ->line("{$this->item->code} ({$this->item->description}) is below its low-stock threshold.")
            ->line("On hand: {$this->item->onHandTotal} {$this->item->unitOfMeasure} (threshold {$this->item->lowStockThreshold}).");
    }
}
