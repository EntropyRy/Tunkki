<?php

declare(strict_types=1);

namespace App\Message;

final readonly class SendBulkEmailDelivery
{
    public function __construct(public int $deliveryId)
    {
    }
}
