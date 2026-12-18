<?php declare(strict_types=1);

namespace Concept\Components\Tags\Services;

use Concept\Components\AdminCrud\Listing\SortQuery;
use Concept\Components\AdminCrud\Support\UniqueSlug;
use Concept\Components\Tags\Dto\TagDto;
use Concept\Components\Tags\Exceptions\TagNotFoundException;
use Concept\Components\Tags\Listing\TagListFilter;
use Concept\Components\Tags\Models\Tag;
use Concept\Components\Tags\Support\TagPalette;
use Cocur\Slugify\SlugifyInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class TagService
{
    private const string ERR_NOT_FOUND = 'Tag not found.';

    public const string SORT_DEFAULT = Tag::FIELD_ID;

    /** @var list<string> */
    public const array SORTABLE = [
        Tag::FIELD_ID,
        Tag::FIELD_NAME,
        Tag::FIELD_SLUG,
        Tag::FIELD_UPDATED_AT,
    ];

    /** @var array<string, string> */
    private const array SORT_COLUMNS = [
        Tag::FIELD_ID => Tag::TABLE_NAME . '.' . Tag::FIELD_ID,
        Tag::FIELD_NAME => Tag::TABLE_NAME . '.' . Tag::FIELD_NAME,
        Tag::FIELD_SLUG => Tag::TABLE_NAME . '.' . Tag::FIELD_SLUG,
        Tag::FIELD_UPDATED_AT => Tag::TABLE_NAME . '.' . Tag::FIELD_UPDATED_AT,
    ];

    public function __construct(
        private readonly Tag $tag,
        private readonly SlugifyInterface $slugify,
        private readonly TagPalette $tagPalette,
    ) {}

    /** @return Builder<Tag> */
    public function query(): Builder
    {
        return $this->tag->newQuery();
    }

    /** @return LengthAwarePaginator<int, Tag> */
    public function paginate(int $perPage, SortQuery $sort, TagListFilter $filter): LengthAwarePaginator
    {
        $query = $this->query();
        $this->applyFilter($query, $filter);
        $query->orderBy(self::SORT_COLUMNS[$sort->column], $sort->direction);

        if ($sort->column !== Tag::FIELD_ID) {
            $query->orderByDesc(Tag::TABLE_NAME . '.' . Tag::FIELD_ID);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /** @param Builder<Tag> $query */
    private function applyFilter(Builder $query, TagListFilter $filter): void
    {
        if ($filter->name !== null) {
            $like = '%' . addcslashes($filter->name, '%_\\') . '%';
            $query->where(Tag::TABLE_NAME . '.' . Tag::FIELD_NAME, 'like', $like);
        }

        if ($filter->slug !== null) {
            $like = '%' . addcslashes($filter->slug, '%_\\') . '%';
            $query->where(Tag::TABLE_NAME . '.' . Tag::FIELD_SLUG, 'like', $like);
        }

        if ($filter->updatedAt !== null) {
            $query->whereDate(Tag::TABLE_NAME . '.' . Tag::FIELD_UPDATED_AT, $filter->updatedAt);
        }
    }

    /** @return Collection<int, Tag> */
    public function all(): Collection
    {
        /** @var Collection<int, Tag> */
        return $this->query()->orderBy(Tag::FIELD_NAME)->get();
    }

    public function count(): int
    {
        return $this->query()->count();
    }

    public function findOrFail(int $id): Tag
    {
        $tag = $this->query()->whereKey($id)->first();
        if ($tag === null) {
            throw new TagNotFoundException(self::ERR_NOT_FOUND);
        }

        return $tag;
    }

    public function findBySlug(string $slug): ?Tag
    {
        /** @var Tag|null */
        return $this->query()->where(Tag::FIELD_SLUG, $slug)->first();
    }

    public function create(TagDto $data): Tag
    {
        $tag = $this->tag->newInstance();
        $this->fill($tag, $data);
        $tag->save();

        return $tag;
    }

    public function update(Tag $tag, TagDto $data): Tag
    {
        $this->fill($tag, $data);
        $tag->save();

        return $tag;
    }

    public function delete(Tag $tag): void
    {
        $tag->delete();
    }

    /**
     * @return array<string, array{bg: string, fg: string}>
     */
    public function palette(): array
    {
        return $this->tagPalette->all();
    }

    /**
     * @return array{bg: string, fg: string}|null
     */
    public function swatch(mixed $key): ?array
    {
        return $this->tagPalette->swatch($key);
    }

    private function fill(Tag $tag, TagDto $data): void
    {
        $ignoreId = $tag->exists ? $tag->getId() : null;
        $slugSource = is_string($data->slug) ? trim($data->slug) : '';
        $resolvedSlug = $this->uniqueSlug(
            $slugSource !== '' ? $slugSource : $data->name,
            $ignoreId,
        );

        $tag->fill([
            Tag::FIELD_NAME => $data->name,
            Tag::FIELD_SLUG => $resolvedSlug,
            Tag::FIELD_ICON => $this->normalizeIcon($data->icon),
            Tag::FIELD_COLOR => $this->normalizeColor($data->color),
        ]);
    }

    private function normalizeIcon(?string $icon): ?string
    {
        $value = is_string($icon) ? trim($icon) : '';
        $value = preg_replace('/^(bi\s+|bi-)/i', '', $value) ?? '';
        $value = strtolower(trim($value));

        return $value !== '' ? $value : null;
    }

    private function normalizeColor(?string $color): ?string
    {
        $value = is_string($color) ? strtolower(trim($color)) : '';
        if ($value === '' || !$this->tagPalette->isValidKey($value)) {
            return null;
        }

        return $value;
    }

    private function uniqueSlug(string $value, ?int $ignoreId): string
    {
        $base = $this->slugify->slugify($value);
        $base = $base !== '' ? $base : 'item';

        $query = $this->query()->where(static function ($q) use ($base): void {
            $q->where(Tag::FIELD_SLUG, $base)
                ->orWhere(Tag::FIELD_SLUG, 'like', UniqueSlug::likeSuffixPattern($base));
        });
        if ($ignoreId !== null) {
            $query->where(Tag::FIELD_ID, '!=', $ignoreId);
        }

        /** @var list<string> $candidates */
        $candidates = $query->pluck(Tag::FIELD_SLUG)->all();

        return UniqueSlug::allocate($base, $candidates);
    }
}
