<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\CreateOrderDTO;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Message\OrderPlacedMessage;
use App\Message\OrderStatusChangedMessage;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class OrderService
{
    public function __construct(
        private readonly OrderRepository       $orderRepository,
        private readonly ProductRepository     $productRepository,
        private readonly EntityManagerInterface $em,
        private readonly MessageBusInterface    $bus,
        private readonly LoggerInterface        $logger,
    ) {}

    public function findByUser(
        UserInterface $user,
        int $page,
        int $limit,
        ?string $status = null,
    ): array {
        return $this->orderRepository->findByUserPaginated(
            user: $user,
            page: $page,
            limit: $limit,
            status: $status,
        );
    }

    public function findById(string $id): ?Order
    {
        return $this->orderRepository->find($id);
    }

    public function create(UserInterface $user, CreateOrderDTO $dto): Order
    {
        $this->em->beginTransaction();

        try {
            $order = new Order($user);

            foreach ($dto->items as $itemData) {
                $product = $this->productRepository->find($itemData['product_id']);

                if (!$product || !$product->isActive()) {
                    throw new \DomainException(
                        sprintf('Product "%s" is not available', $itemData['product_id'])
                    );
                }

                $quantity = (int) $itemData['quantity'];
                if ($quantity <= 0) {
                    throw new \DomainException('Quantity must be positive');
                }

                // Reserve stock (pessimistic locking in production)
                $product->decreaseStock($quantity);

                $orderItem = new OrderItem($order, $product, $quantity);
                $order->addItem($orderItem);
                $this->em->persist($orderItem);
            }

            if ($dto->notes) {
                $order->setNotes($dto->notes);
            }

            $this->em->persist($order);
            $this->em->flush();
            $this->em->commit();

            // Dispatch async event for notifications, invoices, etc.
            $this->bus->dispatch(new OrderPlacedMessage((string) $order->getId()));

            $this->logger->info('Order created', [
                'order_id'     => $order->getId(),
                'order_number' => $order->getOrderNumber(),
                'user_id'      => $user->getUserIdentifier(),
            ]);

            return $order;

        } catch (\Throwable $e) {
            $this->em->rollback();
            $this->logger->error('Order creation failed', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function updateStatus(Order $order, string $newStatus): Order
    {
        $oldStatus = $order->getStatus();
        $order->transitionTo($newStatus);
        $this->em->flush();

        $this->bus->dispatch(new OrderStatusChangedMessage(
            orderId: (string) $order->getId(),
            fromStatus: $oldStatus,
            toStatus: $newStatus,
        ));

        $this->logger->info('Order status changed', [
            'order_id'   => $order->getId(),
            'from_status' => $oldStatus,
            'to_status'  => $newStatus,
        ]);

        return $order;
    }

    public function cancel(Order $order): Order
    {
        return $this->updateStatus($order, Order::STATUS_CANCELLED);
    }
}
