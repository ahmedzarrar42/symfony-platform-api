<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\OrderPlacedMessage;
use App\Repository\OrderRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class OrderPlacedHandler
{
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(OrderPlacedMessage $message): void
    {
        $order = $this->orderRepository->find($message->orderId);

        if (!$order) {
            $this->logger->error('OrderPlacedHandler: order not found', [
                'order_id' => $message->orderId,
            ]);
            return;
        }

        // Simulate sending confirmation email, generating invoice PDF, etc.
        $this->logger->info('Processing order placed event', [
            'order_id'     => $order->getId(),
            'order_number' => $order->getOrderNumber(),
            'user_email'   => $order->getUser()->getEmail(),
            'total'        => $order->getTotalAmount(),
        ]);

        // In production: dispatch MailerInterface to send confirmation email
        // In production: dispatch PDF invoice generation job
    }
}
