<?php declare(strict_types=1);

namespace Concept\Components\Tags\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Tag extends Model
{
    public const string TABLE_NAME = 'tags';

    public const string FIELD_ID = 'id';
    public const string FIELD_NAME = 'name';
    public const string FIELD_SLUG = 'slug';
    public const string FIELD_ICON = 'icon';
    public const string FIELD_COLOR = 'color';
    public const string FIELD_CREATED_AT = 'created_at';
    public const string FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    /** @var list<string> */
    protected $fillable = [
        self::FIELD_NAME,
        self::FIELD_SLUG,
        self::FIELD_ICON,
        self::FIELD_COLOR,
    ];

    public function getId(): int
    {
        $id = $this->getAttribute(self::FIELD_ID);

        return is_numeric($id) ? (int) $id : 0;
    }

    public function getName(): string
    {
        $name = $this->getAttribute(self::FIELD_NAME);

        return is_string($name) ? $name : '';
    }

    public function getSlug(): string
    {
        $slug = $this->getAttribute(self::FIELD_SLUG);

        return is_string($slug) ? $slug : '';
    }

    public function getIcon(): ?string
    {
        $icon = $this->getAttribute(self::FIELD_ICON);

        return is_string($icon) && $icon !== '' ? $icon : null;
    }

    public function getColor(): ?string
    {
        $color = $this->getAttribute(self::FIELD_COLOR);

        return is_string($color) && $color !== '' ? $color : null;
    }

    /**
     * @template TRelatedModel of Model
     * @param class-string<TRelatedModel> $related
     * @return MorphToMany<TRelatedModel, $this>
     */
    public function morphedByManyType(string $related): MorphToMany
    {
        return $this->morphedByMany($related, 'taggable');
    }
}
