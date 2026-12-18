<?php declare(strict_types=1);

namespace Concept\Components\Categories\Models;

use Concept\Components\NestedSet\Concerns\HasNestedSet;
use Concept\Components\NestedSet\Schema\NestedSetSchema;
use Illuminate\Database\Eloquent\Model;
use Kalnoy\Nestedset\Collection as NestedSetCollection;
use Kalnoy\Nestedset\QueryBuilder as NestedSetQueryBuilder;

/**
 * @method static NestedSetQueryBuilder query()
 * @method static NestedSetQueryBuilder withDepth(string $as = 'depth')
 * @method static NestedSetQueryBuilder defaultOrder(string $dir = 'asc')
 * @method static bool fixTree(mixed $root = null)
 * @method NestedSetQueryBuilder newQuery()
 * @method NestedSetCollection newCollection(list<Model> $models = [])
 */
class Category extends Model
{
    use HasNestedSet;

    public const string TABLE_NAME = 'categories';

    public const string FIELD_ID = 'id';
    public const string FIELD_NAME = 'name';
    public const string FIELD_SLUG = 'slug';
    public const string FIELD_DESCRIPTION = 'description';
    public const string FIELD_PARENT_ID = NestedSetSchema::FIELD_PARENT_ID;
    public const string FIELD_LFT = NestedSetSchema::FIELD_LFT;
    public const string FIELD_RGT = NestedSetSchema::FIELD_RGT;
    public const string FIELD_CREATED_AT = 'created_at';
    public const string FIELD_UPDATED_AT = 'updated_at';

    protected $table = self::TABLE_NAME;

    /** @var list<string> */
    protected $fillable = [
        self::FIELD_NAME,
        self::FIELD_SLUG,
        self::FIELD_DESCRIPTION,
        self::FIELD_PARENT_ID,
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

    public function getDescription(): ?string
    {
        $description = $this->getAttribute(self::FIELD_DESCRIPTION);

        return is_string($description) ? $description : null;
    }

    public function getParentId(): ?int
    {
        $parentId = $this->getAttribute(self::FIELD_PARENT_ID);

        return is_numeric($parentId) ? (int) $parentId : null;
    }

    public function getDepth(): int
    {
        $depth = $this->getAttribute('depth');

        return is_numeric($depth) ? (int) $depth : 0;
    }
}
