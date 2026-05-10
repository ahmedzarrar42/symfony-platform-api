<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\CreateProductDTO;
use App\DTO\UpdateProductDTO;
use App\Entity\Product;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;

class ProductService
{
    private const CACHE_TTL     = 300;  // 5 minutes
    private const CACHE_PREFIX  = 'product_';

    public function __construct(
        private readonly ProductRepository    $productRepository,
        private readonly CategoryRepository   $categoryRepository,
        private readonly EntityManagerInterface $em,
        private readonly CacheItemPoolInterface $cache,
        private readonly LoggerInterface        $logger,
    ) {}

    public function findPaginated(
        int $page,
        int $limit,
        string $status = 'active',
        ?string $categorySlug = null,
        ?string $search = null,
    ): array {
        $cacheKey = sprintf(
            '%slist_%d_%d_%s_%s_%s',
            self::CACHE_PREFIX,
            $page, $limit,
            $status,
            $categorySlug ?? 'all',
            $search ? md5($search) : 'none'
        );

        $cacheItem = $this->cache->getItem($cacheKey);
        if ($cacheItem->isHit()) {
            $this->logger->debug('Cache hit for product list', ['key' => $cacheKey]);
            return $cacheItem->get();
        }

        $result = $this->productRepository->findPaginated(
            page: $page,
            limit: $limit,
            status: $status,
            categorySlug: $categorySlug,
            search: $search,
        );

        $cacheItem->set($result)->expiresAfter(self::CACHE_TTL);
        $this->cache->save($cacheItem);

        return $result;
    }

    public function findById(string $id): ?Product
    {
        $cacheKey  = self::CACHE_PREFIX . $id;
        $cacheItem = $this->cache->getItem($cacheKey);

        if ($cacheItem->isHit()) {
            return $cacheItem->get();
        }

        $product = $this->productRepository->find($id);

        if ($product) {
            $cacheItem->set($product)->expiresAfter(self::CACHE_TTL);
            $this->cache->save($cacheItem);
        }

        return $product;
    }

    public function create(CreateProductDTO $dto): Product
    {
        $product = new Product();
        $product->setName($dto->name);
        $product->setDescription($dto->description);
        $product->setPrice($dto->price);
        $product->setStock($dto->stock);
        $product->setStatus($dto->status ?? 'active');

        if ($dto->sku) {
            $product->setSku($dto->sku);
        }

        if ($dto->categoryId) {
            $category = $this->categoryRepository->find($dto->categoryId);
            if ($category) {
                $product->setCategory($category);
            }
        }

        $this->em->persist($product);
        $this->em->flush();

        $this->invalidateListCache();
        $this->logger->info('Product created', ['id' => $product->getId()]);

        return $product;
    }

    public function update(Product $product, UpdateProductDTO $dto): Product
    {
        if ($dto->name !== null)        $product->setName($dto->name);
        if ($dto->description !== null) $product->setDescription($dto->description);
        if ($dto->price !== null)       $product->setPrice($dto->price);
        if ($dto->stock !== null)       $product->setStock($dto->stock);
        if ($dto->status !== null)      $product->setStatus($dto->status);
        if ($dto->sku !== null)         $product->setSku($dto->sku);

        if ($dto->categoryId !== null) {
            $category = $this->categoryRepository->find($dto->categoryId);
            $product->setCategory($category);
        }

        $this->em->flush();

        $this->invalidateProductCache((string) $product->getId());
        $this->logger->info('Product updated', ['id' => $product->getId()]);

        return $product;
    }

    public function delete(Product $product): void
    {
        $id = (string) $product->getId();
        $product->setStatus('archived');
        $this->em->flush();

        $this->invalidateProductCache($id);
        $this->invalidateListCache();
        $this->logger->info('Product archived (soft-deleted)', ['id' => $id]);
    }

    private function invalidateProductCache(string $id): void
    {
        $this->cache->deleteItem(self::CACHE_PREFIX . $id);
    }

    private function invalidateListCache(): void
    {
        // Invalidate by prefix — in production use cache tags for granularity
        $this->cache->clear();
    }
}
