<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\MembershipRole;
use App\Enums\QueueName;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MembershipInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private const string CHANNEL_MAIL = 'mail';

    public function __construct(
        public readonly string $tenantName,
        public readonly MembershipRole $role,
    ) {
        $this->onQueue(QueueName::Mail->value);
        $this->afterCommit();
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
            ->subject("You have been invited to {$this->tenantName}")
            ->line("You have been added to {$this->tenantName} with the role {$this->role->value}.");
    }
}
