<?php declare(strict_types=1);

namespace Concept\Components\Categories\Dto;

use Concept\Extensions\CastingValinor\Contracts\DtoInterface;
use Concept\Extensions\CastingValinor\Dto\Dto;

/** Payload for creating or updating a category. */
final class CategoryDto extends Dto implements DtoInterface
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $slug = null,
        public readonly ?string $description = null,
        public readonly ?int $parent_id = null,
    ) {}
}
