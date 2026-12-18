# Admin CRUD

Shared admin listing helpers and table/form Twig chrome for Concept apps.

## Install

```bash
composer require php-concept/component-admin-crud
```

```php
use Concept\Components\AdminCrud\AdminCrudComponent;

return [
    'components' => [
        'list' => [
            AdminCrudComponent::class,
        ],
    ],
];
```

## Listing (PHP)

```php
use Concept\Components\AdminCrud\Listing\ListingView;
use Concept\Components\AdminCrud\Listing\SortQuery;

$sort = SortQuery::from($query, $sortable, $defaultColumn, SortQuery::DESC);
$filter = MyListFilter::from($query); // implements ListFilterInterface

return $this->view->create('@dashboard/…', [
    'items' => $service->paginate($perPage, $sort, $filter),
    ...ListingView::of($sort, $filter)->toArray(),
]);
```

Helpers: `ListFilterSupport::optionalString|optionalDate|optionalInt|optionalPositiveInt`.

`UniqueSlug::allocate($base, $candidates)` — one-shot unique slug from a candidate list (exact `$base` + numeric `$base-N`); pair with a single `WHERE slug = ? OR slug LIKE 'base-%'` query instead of N× `EXISTS`.

## Twig chrome

| Partial | Role |
|---------|------|
| `@admin-crud/sortable-th.twig` | Sortable table header link |
| `@admin-crud/pagination.twig` | Bootstrap pagination for LengthAwarePaginator |
| `@admin-crud/field-errors.twig` | Per-field validation errors |

Domain list filters and full CRUD pages stay in the app (or domain components).
