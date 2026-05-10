<?php

declare(strict_types=1);

namespace App\Message;

final readonly class OrderStatusChangedMessage
{
    public function __construct(
        public string $orderId,
        public string $fromStatus,
        public string $toStatus,
    ) {}
}
