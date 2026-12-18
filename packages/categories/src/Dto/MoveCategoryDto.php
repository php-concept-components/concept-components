<?php declare(strict_types=1);

namespace Concept\Components\Categories\Dto;

use Concept\Extensions\CastingValinor\Contracts\DtoInterface;
use Concept\Extensions\CastingValinor\Dto\Dto;

final class MoveCategoryDto extends Dto implements DtoInterface
{
    public const string POSITION_INSIDE = 'inside';
    public const string POSITION_BEFORE = 'before';
    public const string POSITION_AFTER = 'after';
    public const string POSITION_ROOT = 'root';

    public function __construct(
        public readonly int $id,
        public readonly string $position,
        public readonly ?int $target_id = null,
    ) {}
}
