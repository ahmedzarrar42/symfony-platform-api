<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateProductDTO
{
    #[Assert\Length(min: 2, max: 255)]
    public ?string $name = null;

    public ?string $description = null;

    #[Assert\Positive]
    public ?string $price = null;

    #[Assert\PositiveOrZero]
    public ?int $stock = null;

    #[Assert\Choice(choices: ['active', 'inactive', 'archived'])]
    public ?string $status = null;

    public ?string $sku = null;

    public ?string $categoryId = null;
}
