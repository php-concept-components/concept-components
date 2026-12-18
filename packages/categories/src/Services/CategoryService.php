<?php declare(strict_types=1);

namespace Concept\Components\Categories\Services;

use Concept\Components\AdminCrud\Listing\SortQuery;
use Concept\Components\AdminCrud\Support\UniqueSlug;
use Concept\Components\Categories\Dto\CategoryDto;
use Concept\Components\Categories\Dto\MoveCategoryDto;
use Concept\Components\Categories\Exceptions\CategoryNotFoundException;
use Concept\Components\Categories\Exceptions\InvalidCategoryParentException;
use Concept\Components\Categories\Listing\CategoryListFilter;
use Concept\Components\Categories\Models\Category;
use Concept\Components\NestedSet\Support\TreeLabel;
use Cocur\Slugify\SlugifyInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Capsule\Manager as CapsuleManager;
use Illuminate\Database\Eloquent\Collection;
use Kalnoy\Nestedset\Collection as NestedSetCollection;
use Kalnoy\Nestedset\QueryBuilder as NestedSetQueryBuilder;

final class CategoryService
{
    private const string ERR_NOT_FOUND = 'Category not found.';
    private const string ERR_PARENT = 'Invalid parent category.';
    private const string ERR_PARENT_SELF = 'A category cannot be its own parent.';
    private const string ERR_PARENT_DESCENDANT = 'A category cannot be moved under its descendant.';
    private const string ERR_TARGET = 'Invalid move target.';
    private const string ERR_TARGET_REQUIRED = 'Move target is required for this position.';
    private const string ERR_TARGET_SELF = 'Cannot move a category relative to itself.';
    private const string ERR_TARGET_DESCENDANT = 'Cannot move a category under its descendant.';
    private const string ERR_POSITION = 'Unknown move position.';

    public const string SORT_DEFAULT = Category::FIELD_LFT;

    /** @var list<string> */
    public const array SORTABLE = [
        Category::FIELD_LFT,
        Category::FIELD_ID,
        Category::FIELD_NAME,
        Category::FIELD_SLUG,
        Category::FIELD_UPDATED_AT,
    ];

    /** @var array<string, string> */
    private const array SORT_COLUMNS = [
        Category::FIELD_LFT => Category::TABLE_NAME . '.' . Category::FIELD_LFT,
        Category::FIELD_ID => Category::TABLE_NAME . '.' . Category::FIELD_ID,
        Category::FIELD_NAME => Category::TABLE_NAME . '.' . Category::FIELD_NAME,
        Category::FIELD_SLUG => Category::TABLE_NAME . '.' . Category::FIELD_SLUG,
        Category::FIELD_UPDATED_AT => Category::TABLE_NAME . '.' . Category::FIELD_UPDATED_AT,
    ];

    public function __construct(
        private readonly Category $category,
        private readonly SlugifyInterface $slugify,
    ) {}

    public function query(): NestedSetQueryBuilder
    {
        return $this->category->newQuery();
    }

    /** @return LengthAwarePaginator<int, Category> */
    public function paginate(int $perPage, SortQuery $sort, CategoryListFilter $filter): LengthAwarePaginator
    {
        $query = $this->query()->withDepth();
        $this->applyFilter($query, $filter);
        $query->orderBy(self::SORT_COLUMNS[$sort->column], $sort->direction);

        if ($sort->column !== Category::FIELD_ID && $sort->column !== Category::FIELD_LFT) {
            $query->orderBy(Category::TABLE_NAME . '.' . Category::FIELD_LFT);
        }

        /** @var LengthAwarePaginator<int, Category> */
        return $query->paginate($perPage)->withQueryString();
    }

    private function applyFilter(NestedSetQueryBuilder $query, CategoryListFilter $filter): void
    {
        if ($filter->name !== null) {
            $like = '%' . addcslashes($filter->name, '%_\\') . '%';
            $query->where(Category::TABLE_NAME . '.' . Category::FIELD_NAME, 'like', $like);
        }

        if ($filter->slug !== null) {
            $like = '%' . addcslashes($filter->slug, '%_\\') . '%';
            $query->where(Category::TABLE_NAME . '.' . Category::FIELD_SLUG, 'like', $like);
        }

        if ($filter->updatedAt !== null) {
            $query->whereDate(Category::TABLE_NAME . '.' . Category::FIELD_UPDATED_AT, $filter->updatedAt);
        }
    }

    /** @return Collection<int, Category> */
    public function all(): Collection
    {
        /** @var Collection<int, Category> */
        return $this->query()
            ->withDepth()
            ->defaultOrder()
            ->get();
    }

    /**
     * Nested tree for admin index (roots with children).
     * When filters are active, returns a flat depth-ordered list (no nesting) so matches stay visible.
     *
     * @return Collection<int, Category>
     */
    public function tree(CategoryListFilter $filter): Collection
    {
        $query = $this->query()->defaultOrder();
        $this->applyFilter($query, $filter);

        if ($filter->isActive()) {
            /** @var Collection<int, Category> */
            return $query->withDepth()->get();
        }

        $nodes = $query->get();
        if (!$nodes instanceof NestedSetCollection) {
            /** @var Collection<int, Category> */
            return $nodes;
        }

        /** @var Collection<int, Category> */
        return $nodes->toTree();
    }

    /**
     * Flat options for parent &lt;select&gt;: id => tree label.
     * Excludes $excludeId and all of its descendants (cannot parent under self/children).
     *
     * @return array<int, string>
     */
    public function parentOptions(?int $excludeId = null): array
    {
        $query = $this->query()->withDepth()->defaultOrder();

        if ($excludeId !== null) {
            $exclude = $this->query()->whereKey($excludeId)->first();
            if ($exclude instanceof Category) {
                $query->whereNotDescendantOf($exclude)->whereKeyNot($excludeId);
            } else {
                $query->whereKeyNot($excludeId);
            }
        }

        /** @var array<int, string> $options */
        $options = [];
        foreach ($query->get() as $node) {
            if (!$node instanceof Category) {
                continue;
            }
            $id = $node->getId();
            if ($excludeId !== null && $id === $excludeId) {
                continue;
            }
            $options[$id] = TreeLabel::forSelect($node->getName(), $node->getDepth());
        }

        return $options;
    }

    public function count(): int
    {
        return $this->query()->count();
    }

    public function findOrFail(int $id): Category
    {
        $category = $this->query()->whereKey($id)->first();
        if (!$category instanceof Category) {
            throw new CategoryNotFoundException(self::ERR_NOT_FOUND);
        }

        return $category;
    }

    public function findBySlug(string $slug): ?Category
    {
        $category = $this->query()->where(Category::FIELD_SLUG, $slug)->first();

        return $category instanceof Category ? $category : null;
    }

    public function create(CategoryDto $dto): Category
    {
        $category = $this->category->newInstance();
        $this->fillAttributes($category, $dto);
        $this->placeInTree($category, $dto->parent_id, isNew: true);
        $category->save();

        return $category;
    }

    public function update(Category $category, CategoryDto $dto): Category
    {
        $this->fillAttributes($category, $dto);
        $this->placeInTree($category, $dto->parent_id, isNew: false);
        $category->save();

        return $category;
    }

    public function delete(Category $category): void
    {
        $category->delete();
    }

    public function move(MoveCategoryDto $dto): Category
    {
        $category = $this->findOrFail($dto->id);

        CapsuleManager::connection()->transaction(function () use ($category, $dto): void {
            match ($dto->position) {
                MoveCategoryDto::POSITION_ROOT => $this->moveToRoot($category),
                MoveCategoryDto::POSITION_INSIDE => $this->moveInside($category, $dto->target_id),
                MoveCategoryDto::POSITION_BEFORE => $this->moveBefore($category, $dto->target_id),
                MoveCategoryDto::POSITION_AFTER => $this->moveAfter($category, $dto->target_id),
                default => throw new InvalidCategoryParentException(self::ERR_POSITION),
            };
        });

        return $category->refresh();
    }

    private function moveToRoot(Category $category): void
    {
        if (!$category->isRoot()) {
            $category->saveAsRoot();
        }
    }

    private function moveInside(Category $category, ?int $targetId): void
    {
        $target = $this->requireMoveTarget($category, $targetId);
        $category->appendToNode($target);
        $category->save();
    }

    private function moveBefore(Category $category, ?int $targetId): void
    {
        $target = $this->requireMoveTarget($category, $targetId);
        $category->insertBeforeNode($target);
    }

    private function moveAfter(Category $category, ?int $targetId): void
    {
        $target = $this->requireMoveTarget($category, $targetId);
        $category->insertAfterNode($target);
    }

    private function requireMoveTarget(Category $category, ?int $targetId): Category
    {
        if ($targetId === null) {
            throw new InvalidCategoryParentException(self::ERR_TARGET_REQUIRED);
        }

        if ($targetId === $category->getId()) {
            throw new InvalidCategoryParentException(self::ERR_TARGET_SELF);
        }

        $target = $this->query()->whereKey($targetId)->first();
        if (!$target instanceof Category) {
            throw new InvalidCategoryParentException(self::ERR_TARGET);
        }

        if ($category->isAncestorOf($target)) {
            throw new InvalidCategoryParentException(self::ERR_TARGET_DESCENDANT);
        }

        return $target;
    }

    private function fillAttributes(Category $category, CategoryDto $dto): void
    {
        $ignoreId = $category->exists ? $category->getId() : null;
        $slugSource = is_string($dto->slug) ? trim($dto->slug) : '';
        $slug = $this->uniqueSlug(
            $slugSource !== '' ? $slugSource : $dto->name,
            $ignoreId,
        );

        $category->fill([
            Category::FIELD_NAME => $dto->name,
            Category::FIELD_SLUG => $slug,
            Category::FIELD_DESCRIPTION => $dto->description !== null && trim($dto->description) !== ''
                ? $dto->description
                : null,
        ]);
    }

    private function placeInTree(Category $category, ?int $parentId, bool $isNew): void
    {
        if ($parentId === null) {
            if ($isNew || !$category->isRoot()) {
                $category->makeRoot();
            }

            return;
        }

        if ($category->exists && $parentId === $category->getId()) {
            throw new InvalidCategoryParentException(self::ERR_PARENT_SELF);
        }

        $parent = $this->query()->whereKey($parentId)->first();
        if (!$parent instanceof Category) {
            throw new InvalidCategoryParentException(self::ERR_PARENT);
        }

        if ($category->exists && $category->isAncestorOf($parent)) {
            throw new InvalidCategoryParentException(self::ERR_PARENT_DESCENDANT);
        }

        if ($category->getParentId() !== $parentId) {
            $category->appendToNode($parent);
        }
    }

    private function uniqueSlug(string $value, ?int $ignoreId): string
    {
        $base = $this->slugify->slugify($value);
        $base = $base !== '' ? $base : 'item';

        $query = $this->query()->where(static function ($q) use ($base): void {
            $q->where(Category::FIELD_SLUG, $base)
                ->orWhere(Category::FIELD_SLUG, 'like', UniqueSlug::likeSuffixPattern($base));
        });
        if ($ignoreId !== null) {
            $query->where(Category::FIELD_ID, '!=', $ignoreId);
        }

        /** @var list<string> $candidates */
        $candidates = $query->pluck(Category::FIELD_SLUG)->all();

        return UniqueSlug::allocate($base, $candidates);
    }
}
