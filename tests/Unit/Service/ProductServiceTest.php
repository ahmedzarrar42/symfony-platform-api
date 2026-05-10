<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\DTO\CreateProductDTO;
use App\DTO\UpdateProductDTO;
use App\Entity\Product;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Service\ProductService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;

#[CoversClass(ProductService::class)]
class ProductServiceTest extends TestCase
{
    private ProductService $service;

    private ProductRepository&MockObject    $productRepository;
    private CategoryRepository&MockObject   $categoryRepository;
    private EntityManagerInterface&MockObject $em;
    private CacheItemPoolInterface&MockObject $cache;
    private LoggerInterface&MockObject       $logger;

    protected function setUp(): void
    {
        $this->productRepository  = $this->createMock(ProductRepository::class);
        $this->categoryRepository = $this->createMock(CategoryRepository::class);
        $this->em                 = $this->createMock(EntityManagerInterface::class);
        $this->cache              = $this->createMock(CacheItemPoolInterface::class);
        $this->logger             = $this->createMock(LoggerInterface::class);

        $this->service = new ProductService(
            productRepository: $this->productRepository,
            categoryRepository: $this->categoryRepository,
            em: $this->em,
            cache: $this->cache,
            logger: $this->logger,
        );
    }

    #[Test]
    public function it_returns_cached_product_list_on_cache_hit(): void
    {
        $cachedData = ['items' => [new Product()], 'total' => 1];
        $cacheItem  = $this->createMock(CacheItemInterface::class);

        $cacheItem->expects($this->once())->method('isHit')->willReturn(true);
        $cacheItem->expects($this->once())->method('get')->willReturn($cachedData);

        $this->cache->expects($this->once())->method('getItem')->willReturn($cacheItem);

        // Should NOT hit the database
        $this->productRepository->expects($this->never())->method('findPaginated');

        $result = $this->service->findPaginated(page: 1, limit: 10);

        $this->assertSame($cachedData, $result);
    }

    #[Test]
    public function it_fetches_from_db_and_caches_on_cache_miss(): void
    {
        $dbData    = ['items' => [new Product()], 'total' => 1];
        $cacheItem = $this->createMock(CacheItemInterface::class);

        $cacheItem->expects($this->once())->method('isHit')->willReturn(false);
        $cacheItem->expects($this->once())->method('set')->with($dbData)->willReturnSelf();
        $cacheItem->expects($this->once())->method('expiresAfter')->willReturnSelf();

        $this->cache->expects($this->once())->method('getItem')->willReturn($cacheItem);
        $this->cache->expects($this->once())->method('save')->with($cacheItem);

        $this->productRepository
            ->expects($this->once())
            ->method('findPaginated')
            ->willReturn($dbData);

        $result = $this->service->findPaginated(page: 1, limit: 10);

        $this->assertSame($dbData, $result);
    }

    #[Test]
    public function it_creates_a_product_and_persists_it(): void
    {
        $dto            = new CreateProductDTO();
        $dto->name      = 'New Widget';
        $dto->price     = '29.99';
        $dto->stock     = 100;
        $dto->status    = 'active';

        $this->em->expects($this->once())->method('persist');
        $this->em->expects($this->once())->method('flush');
        $this->cache->expects($this->once())->method('clear');
        $this->logger->expects($this->once())->method('info');

        $product = $this->service->create($dto);

        $this->assertInstanceOf(Product::class, $product);
        $this->assertSame('New Widget', $product->getName());
        $this->assertSame('29.99', $product->getPrice());
        $this->assertSame(100, $product->getStock());
    }

    #[Test]
    public function it_updates_only_provided_fields(): void
    {
        $product = new Product();
        $product->setName('Original Name');
        $product->setPrice('10.00');
        $product->setStock(5);

        $dto        = new UpdateProductDTO();
        $dto->price = '15.99';  // Only update price

        $cacheItem = $this->createMock(CacheItemInterface::class);
        $this->cache->method('getItem')->willReturn($cacheItem);

        $this->em->expects($this->once())->method('flush');

        $updated = $this->service->update($product, $dto);

        $this->assertSame('Original Name', $updated->getName());  // Unchanged
        $this->assertSame('15.99', $updated->getPrice());          // Updated
        $this->assertSame(5, $updated->getStock());                // Unchanged
    }

    #[Test]
    public function it_soft_deletes_a_product_by_archiving(): void
    {
        $product = new Product();
        $product->setName('To Delete');
        $product->setStatus('active');

        $this->em->expects($this->once())->method('flush');

        $this->service->delete($product);

        $this->assertSame('archived', $product->getStatus());
    }

    #[Test]
    public function it_returns_null_when_product_not_found(): void
    {
        $cacheItem = $this->createMock(CacheItemInterface::class);
        $cacheItem->method('isHit')->willReturn(false);

        $this->cache->method('getItem')->willReturn($cacheItem);
        $this->productRepository->method('find')->willReturn(null);

        $result = $this->service->findById('nonexistent-id');

        $this->assertNull($result);
    }
}
