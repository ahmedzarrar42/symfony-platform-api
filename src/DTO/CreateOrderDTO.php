<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateOrderDTO
{
    #[Assert\NotBlank]
    #[Assert\Count(min: 1)]
    public array $items = [];

    public ?string $notes = null;
}
