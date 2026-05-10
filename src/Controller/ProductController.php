<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\CreateProductDTO;
use App\DTO\UpdateProductDTO;
use App\Service\ProductService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/v1/products', name: 'api_products_')]
class ProductController extends AbstractController
{
    public function __construct(
        private readonly ProductService      $productService,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface  $validator,
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page     = max(1, (int) $request->query->get('page', 1));
        $limit    = min(100, max(1, (int) $request->query->get('limit', 20)));
        $status   = $request->query->get('status', 'active');
        $category = $request->query->get('category');
        $search   = $request->query->get('search');

        $result = $this->productService->findPaginated(
            page: $page,
            limit: $limit,
            status: $status,
            categorySlug: $category,
            search: $search,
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
        $product = $this->productService->findById($id);

        if (!$product) {
            return $this->json(['message' => 'Product not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json(['data' => $product]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request): JsonResponse
    {
        /** @var CreateProductDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            CreateProductDTO::class,
            'json'
        );

        $violations = $this->validator->validate($dto);
        if (count($violations) > 0) {
            return $this->json(
                ['errors' => $this->formatViolations($violations)],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $product = $this->productService->create($dto);

        return $this->json(
            ['data' => $product, 'message' => 'Product created successfully'],
            Response::HTTP_CREATED
        );
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(string $id, Request $request): JsonResponse
    {
        $product = $this->productService->findById($id);

        if (!$product) {
            return $this->json(['message' => 'Product not found'], Response::HTTP_NOT_FOUND);
        }

        /** @var UpdateProductDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            UpdateProductDTO::class,
            'json'
        );

        $violations = $this->validator->validate($dto);
        if (count($violations) > 0) {
            return $this->json(
                ['errors' => $this->formatViolations($violations)],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $updated = $this->productService->update($product, $dto);

        return $this->json(['data' => $updated, 'message' => 'Product updated successfully']);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(string $id): JsonResponse
    {
        $product = $this->productService->findById($id);

        if (!$product) {
            return $this->json(['message' => 'Product not found'], Response::HTTP_NOT_FOUND);
        }

        $this->productService->delete($product);

        return $this->json(['message' => 'Product deleted successfully'], Response::HTTP_OK);
    }

    private function formatViolations(iterable $violations): array
    {
        $errors = [];
        foreach ($violations as $violation) {
            $errors[$violation->getPropertyPath()][] = $violation->getMessage();
        }
        return $errors;
    }
}
