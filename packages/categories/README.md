# Categories

Nested-set categories for Concept apps: Eloquent model (`kalnoy` via `component-nested-set`), admin tree + DnD move, select partials.

Requires a `categories` table (app migration) plus package migrations that add nested-set columns and drop legacy `sort_order` when present.

## Install

```bash
composer require php-concept/component-categories
```

Register the component and ensure `SlugifyInterface` is bound (e.g. `Cocur\Slugify\Slugify`). Publish nested-set assets if you use tree DnD:

```bash
composer console component:publish-assets
```

```php
use Concept\Components\Categories\CategoriesComponent;
use Concept\Components\NestedSet\NestedSetComponent;

return [
    'components' => [
        'list' => [
            NestedSetComponent::class,
            CategoriesComponent::class,
        ],
    ],
];
```

## Model

```php
use Concept\Components\Categories\Models\Category as BaseCategory;

final class Category extends BaseCategory
{
    // app relations, e.g. posts()
}
```

Or use `Concept\Components\Categories\Models\Category` directly.

## Admin

Requires `php-concept/component-admin-crud`. App keeps thin shells + `CategoryController`; content views live in the package:

| View | Role |
|------|------|
| `@categories/admin/index.twig` | Tree / flat list + DnD (Sortable via `@nested-set/sortable.twig`) |
| `@categories/admin/form.twig` | Create / edit |
| `@categories/admin/_tree_select.twig` | Shared `<select>` for parent / post category |

```php
use Concept\Components\Categories\Services\CategoryService;
use Concept\Components\Categories\Http\Requests\StoreCategoryRequest;
use Concept\Components\Categories\Dto\CategoryDto;

public function store(StoreCategoryRequest $request, CategoryService $categories): ResponseInterface
{
    /** @var CategoryDto $dto */
    $dto = $request->toDto();
    $categories->create($dto);
    // …
}
```

Move API: `MoveCategoryRequest` → `CategoryService::move()` (`root` | `inside` | `before` | `after`).

## Layout

```
packages/categories/
  src/          ← PSR-4 Concept\Components\Categories\
  views/        ← @categories/*
  composer.json
  README.md
```
