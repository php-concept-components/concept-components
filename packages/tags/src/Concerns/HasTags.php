<?php declare(strict_types=1);

namespace Concept\Components\Tags\Concerns;

use Concept\Components\Tags\Models\Tag;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/**
 * @phpstan-require-extends \Illuminate\Database\Eloquent\Model
 */
trait HasTags
{
    public const string RELATION_TAGS = 'tags';

    /** @return MorphToMany<Tag, $this> */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }
}
