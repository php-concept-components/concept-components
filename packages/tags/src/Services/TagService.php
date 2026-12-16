<?php declare(strict_types=1);

namespace Concept\Components\Tags\Services;

use Concept\Components\Tags\Exceptions\TagNotFoundException;
use Concept\Components\Tags\Models\Tag;
use Concept\Components\Tags\Support\TagPalette;
use Cocur\Slugify\SlugifyInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class TagService
{
    private const string ERR_NOT_FOUND = 'Tag not found.';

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

    public function create(
        string $name,
        ?string $slug = null,
        ?string $icon = null,
        ?string $color = null,
    ): Tag {
        $tag = $this->tag->newInstance();
        $this->fill($tag, $name, $slug, $icon, $color);
        $tag->save();

        return $tag;
    }

    public function update(
        Tag $tag,
        string $name,
        ?string $slug = null,
        ?string $icon = null,
        ?string $color = null,
    ): Tag {
        $this->fill($tag, $name, $slug, $icon, $color);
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

    private function fill(
        Tag $tag,
        string $name,
        ?string $slug,
        ?string $icon,
        ?string $color,
    ): void {
        $ignoreId = $tag->exists ? $tag->getId() : null;
        $slugSource = is_string($slug) ? trim($slug) : '';
        $resolvedSlug = $this->uniqueSlug(
            $slugSource !== '' ? $slugSource : $name,
            $ignoreId,
        );

        $normalizedIcon = $this->normalizeIcon($icon);
        $normalizedColor = $this->normalizeColor($color);

        $tag->fill([
            Tag::FIELD_NAME => $name,
            Tag::FIELD_SLUG => $resolvedSlug,
            Tag::FIELD_ICON => $normalizedIcon,
            Tag::FIELD_COLOR => $normalizedColor,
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
        $slug = $base;
        $i = 1;

        while ($this->slugExists($slug, $ignoreId)) {
            $slug = $base . '-' . $i;
            ++$i;
        }

        return $slug;
    }

    private function slugExists(string $slug, ?int $ignoreId): bool
    {
        $query = $this->query()->where(Tag::FIELD_SLUG, $slug);
        if ($ignoreId !== null) {
            $query->where(Tag::FIELD_ID, '!=', $ignoreId);
        }

        return $query->exists();
    }
}
