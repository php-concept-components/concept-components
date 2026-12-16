<?php declare(strict_types=1);

namespace Concept\Components\Tags\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * @internal Host class so PHPStan analyses {@see HasTags}.
 */
final class AnalyzedHasTagsModel extends Model
{
    use HasTags;
}
