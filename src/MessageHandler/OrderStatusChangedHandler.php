<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\OrderStatusChangedMessage;
use App\Repository\OrderRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class OrderStatusChangedHandler
{
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(OrderStatusChangedMessage $message): void
    {
        $order = $this->orderRepository->find($message->orderId);

        if (!$order) {
            $this->logger->error('OrderStatusChangedHandler: order not found', [
                'order_id' => $message->orderId,
            ]);
            return;
        }

        $this->logger->info('Processing order status change event', [
            'order_id'    => $order->getId(),
            'from_status' => $message->fromStatus,
            'to_status'   => $message->toStatus,
        ]);

        // In production: send customer notification email for each status change
        // In production: trigger webhooks for external integrations
        // In production: update fulfillment system (e.g., warehouse)
    }
}
