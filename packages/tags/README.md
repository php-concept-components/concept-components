# Tags

Polymorphic tags for Concept apps: `tags` + `taggables`, palette `{ bg, fg }`, Twig helpers.

## Install

```bash
composer require php-concept/component-tags
```

Register the component and ensure `SlugifyInterface` is bound (e.g. `Cocur\Slugify\Slugify`).

```php
use Concept\Components\Tags\TagsComponent;

return [
    'components' => [
        'list' => [
            TagsComponent::class,
        ],
    ],
];
```

App must register morph aliases for taggable models:

```php
Relation::enforceMorphMap([
    'post' => Post::class,
]);
```

## Attach to a model

```php
use Concept\Components\Tags\Concerns\HasTags;

final class Post extends Model
{
    use HasTags;
}
```

```php
$post->tags()->sync([1, 2, 3]);
```

## Palette

`config/tags.php` (or component defaults):

```php
return [
    'tags' => [
        'palette' => [
            'blue' => ['bg' => '#0d6efd', 'fg' => '#ffffff'],
        ],
    ],
];
```

`tag.color` stores the **key**. Resolve with `tag_swatch(key)` or `TagPalette::swatch()`.

## Twig

```twig
{% include '@tags/badge.twig' with {
  tag: item,
  href: uri('blog.tag', {slug: item.slug}),
} %}
```

Requires `php-concept/component-view-assets` for `asset_css` used by the badge partial.

Published CSS lives in package `assets/`; Twig partials in `views/` (not under `src/`).
