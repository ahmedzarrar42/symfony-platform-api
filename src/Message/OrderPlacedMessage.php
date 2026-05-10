<?php

declare(strict_types=1);

namespace App\Message;

final readonly class OrderPlacedMessage
{
    public function __construct(
        public string $orderId,
    ) {}
}
