<?php declare(strict_types=1);

namespace Concept\Components\Tags\Dto;

use Concept\Extensions\CastingValinor\Contracts\DtoInterface;
use Concept\Extensions\CastingValinor\Dto\Dto;

/** Payload for creating or updating a tag. */
final class TagDto extends Dto implements DtoInterface
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $slug = null,
        public readonly ?string $icon = null,
        public readonly ?string $color = null,
    ) {}
}
