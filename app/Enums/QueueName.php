<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Dedicated queues per type of work, so slow mail delivery never delays inventory checks (and vice versa).
 */
enum QueueName: string
{
    use HasValues;

    case Default = 'default';
    case Mail = 'mail';
    case Inventory = 'inventory';
}
