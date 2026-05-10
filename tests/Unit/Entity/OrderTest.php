<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Order;
use App\Entity\User;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Order::class)]
class OrderTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        $this->user = $this->createMock(User::class);
    }

    #[Test]
    public function it_is_created_with_pending_status(): void
    {
        $order = new Order($this->user);

        $this->assertSame(Order::STATUS_PENDING, $order->getStatus());
    }

    #[Test]
    public function it_generates_a_unique_order_number(): void
    {
        $order1 = new Order($this->user);
        $order2 = new Order($this->user);

        $this->assertStringStartsWith('ORD-', $order1->getOrderNumber());
        $this->assertNotSame($order1->getOrderNumber(), $order2->getOrderNumber());
    }

    #[Test]
    public function it_transitions_from_pending_to_confirmed(): void
    {
        $order = new Order($this->user);
        $order->transitionTo(Order::STATUS_CONFIRMED);

        $this->assertSame(Order::STATUS_CONFIRMED, $order->getStatus());
    }

    #[Test]
    public function it_transitions_from_confirmed_to_shipped(): void
    {
        $order = new Order($this->user);
        $order->transitionTo(Order::STATUS_CONFIRMED);
        $order->transitionTo(Order::STATUS_SHIPPED);

        $this->assertSame(Order::STATUS_SHIPPED, $order->getStatus());
    }

    #[Test]
    public function it_allows_cancellation_from_pending(): void
    {
        $order = new Order($this->user);
        $order->transitionTo(Order::STATUS_CANCELLED);

        $this->assertSame(Order::STATUS_CANCELLED, $order->getStatus());
    }

    #[Test]
    public function it_allows_cancellation_from_confirmed(): void
    {
        $order = new Order($this->user);
        $order->transitionTo(Order::STATUS_CONFIRMED);
        $order->transitionTo(Order::STATUS_CANCELLED);

        $this->assertSame(Order::STATUS_CANCELLED, $order->getStatus());
    }

    #[Test]
    public function it_throws_on_invalid_transition_from_delivered(): void
    {
        $order = new Order($this->user);
        $order->transitionTo(Order::STATUS_CONFIRMED);
        $order->transitionTo(Order::STATUS_SHIPPED);
        $order->transitionTo(Order::STATUS_DELIVERED);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessageMatches('/Cannot transition order from "delivered"/');

        $order->transitionTo(Order::STATUS_CANCELLED);
    }

    #[Test]
    public function it_throws_on_invalid_transition_from_cancelled(): void
    {
        $order = new Order($this->user);
        $order->transitionTo(Order::STATUS_CANCELLED);

        $this->expectException(\DomainException::class);

        $order->transitionTo(Order::STATUS_CONFIRMED);
    }

    #[Test]
    #[DataProvider('invalidTransitionProvider')]
    public function it_rejects_invalid_transitions(string $from, array $fromPath, string $to): void
    {
        $order = new Order($this->user);

        foreach ($fromPath as $status) {
            $order->transitionTo($status);
        }

        $this->expectException(\DomainException::class);
        $order->transitionTo($to);
    }

    public static function invalidTransitionProvider(): array
    {
        return [
            'pending to shipped'    => ['pending',   [],                                    'shipped'],
            'pending to delivered'  => ['pending',   [],                                    'delivered'],
            'shipped to pending'    => ['shipped',   ['confirmed', 'shipped'],               'pending'],
            'shipped to confirmed'  => ['shipped',   ['confirmed', 'shipped'],               'confirmed'],
            'delivered to anything' => ['delivered', ['confirmed', 'shipped', 'delivered'], 'cancelled'],
        ];
    }

    #[Test]
    public function it_can_check_if_transition_is_allowed(): void
    {
        $order = new Order($this->user);

        $this->assertTrue($order->canTransitionTo(Order::STATUS_CONFIRMED));
        $this->assertTrue($order->canTransitionTo(Order::STATUS_CANCELLED));
        $this->assertFalse($order->canTransitionTo(Order::STATUS_SHIPPED));
        $this->assertFalse($order->canTransitionTo(Order::STATUS_DELIVERED));
    }

    #[Test]
    public function it_is_assigned_to_the_given_user(): void
    {
        $order = new Order($this->user);

        $this->assertSame($this->user, $order->getUser());
    }

    #[Test]
    public function it_starts_with_zero_total(): void
    {
        $order = new Order($this->user);

        $this->assertSame('0.00', $order->getTotalAmount());
    }
}
