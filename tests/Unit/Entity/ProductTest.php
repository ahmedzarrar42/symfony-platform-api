<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Product;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Product::class)]
class ProductTest extends TestCase
{
    #[Test]
    public function it_is_created_with_active_status_by_default(): void
    {
        $product = new Product();

        $this->assertSame('active', $product->getStatus());
        $this->assertTrue($product->isActive());
    }

    #[Test]
    public function it_starts_with_zero_stock(): void
    {
        $product = new Product();

        $this->assertSame(0, $product->getStock());
    }

    #[Test]
    public function it_decreases_stock_correctly(): void
    {
        $product = new Product();
        $product->setStock(10);
        $product->decreaseStock(3);

        $this->assertSame(7, $product->getStock());
    }

    #[Test]
    public function it_throws_when_stock_is_insufficient(): void
    {
        $product = new Product();
        $product->setStock(2);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Insufficient stock');

        $product->decreaseStock(5);
    }

    #[Test]
    public function it_allows_decreasing_to_exactly_zero(): void
    {
        $product = new Product();
        $product->setStock(5);
        $product->decreaseStock(5);

        $this->assertSame(0, $product->getStock());
    }

    #[Test]
    public function it_is_not_active_when_status_is_inactive(): void
    {
        $product = new Product();
        $product->setStatus('inactive');

        $this->assertFalse($product->isActive());
    }

    #[Test]
    public function it_generates_a_uuid_on_creation(): void
    {
        $product1 = new Product();
        $product2 = new Product();

        $this->assertNotNull($product1->getId());
        $this->assertNotSame((string) $product1->getId(), (string) $product2->getId());
    }

    #[Test]
    public function it_stores_timestamps_on_creation(): void
    {
        $before  = new \DateTimeImmutable();
        $product = new Product();
        $after   = new \DateTimeImmutable();

        $this->assertGreaterThanOrEqual($before, $product->getCreatedAt());
        $this->assertLessThanOrEqual($after, $product->getCreatedAt());
    }

    #[Test]
    public function it_sets_name_and_description(): void
    {
        $product = new Product();
        $product->setName('Test Product');
        $product->setDescription('A great product');

        $this->assertSame('Test Product', $product->getName());
        $this->assertSame('A great product', $product->getDescription());
    }
}
