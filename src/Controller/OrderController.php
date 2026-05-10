<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\CreateOrderDTO;
use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/v1/orders', name: 'api_orders_')]
#[IsGranted('ROLE_USER')]
class OrderController extends AbstractController
{
    public function __construct(
        private readonly OrderService        $orderService,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface  $validator,
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page   = max(1, (int) $request->query->get('page', 1));
        $limit  = min(50, max(1, (int) $request->query->get('limit', 10)));
        $status = $request->query->get('status');

        $result = $this->orderService->findByUser(
            user: $this->getUser(),
            page: $page,
            limit: $limit,
            status: $status,
        );

        return $this->json([
            'data'       => $result['items'],
            'pagination' => [
                'page'        => $page,
                'limit'       => $limit,
                'total'       => $result['total'],
                'total_pages' => (int) ceil($result['total'] / $limit),
            ],
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(string $id): JsonResponse
    {
        $order = $this->orderService->findById($id);

        if (!$order || $order->getUser() !== $this->getUser()) {
            return $this->json(['message' => 'Order not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json(['data' => $order]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        /** @var CreateOrderDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            CreateOrderDTO::class,
            'json'
        );

        $violations = $this->validator->validate($dto);
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[$violation->getPropertyPath()][] = $violation->getMessage();
            }
            return $this->json(['errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $order = $this->orderService->create($this->getUser(), $dto);
        } catch (\DomainException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return $this->json(
            ['data' => $order, 'message' => 'Order placed successfully'],
            Response::HTTP_CREATED
        );
    }

    #[Route('/{id}/status', name: 'update_status', methods: ['PATCH'])]
    #[IsGranted('ROLE_ADMIN')]
    public function updateStatus(string $id, Request $request): JsonResponse
    {
        $order = $this->orderService->findById($id);

        if (!$order) {
            return $this->json(['message' => 'Order not found'], Response::HTTP_NOT_FOUND);
        }

        $data      = json_decode($request->getContent(), true);
        $newStatus = $data['status'] ?? null;

        if (!$newStatus) {
            return $this->json(['message' => 'Status is required'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $updated = $this->orderService->updateStatus($order, $newStatus);
        } catch (\DomainException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return $this->json(['data' => $updated, 'message' => 'Order status updated']);
    }

    #[Route('/{id}/cancel', name: 'cancel', methods: ['POST'])]
    public function cancel(string $id): JsonResponse
    {
        $order = $this->orderService->findById($id);

        if (!$order || $order->getUser() !== $this->getUser()) {
            return $this->json(['message' => 'Order not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->orderService->cancel($order);
        } catch (\DomainException $e) {
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return $this->json(['message' => 'Order cancelled successfully']);
    }
}
