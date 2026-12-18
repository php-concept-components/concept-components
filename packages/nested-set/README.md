# Nested Set

Nested set trees for Concept Eloquent models. Thin wrapper around [`kalnoy/nestedset`](https://github.com/lazychaser/laravel-nestedset).

Requires `php-concept/extension-database-eloquent` (Capsule + `illuminate/events` dispatcher).

## Install

```bash
composer require php-concept/component-nested-set
```

```php
use Concept\Components\NestedSet\NestedSetComponent;

return [
    'components' => [
        'list' => [
            NestedSetComponent::class,
        ],
    ],
];
```

## Schema

Default columns: `_lft`, `_rgt`, `parent_id`.

```php
use Concept\Components\NestedSet\Schema\NestedSetSchema;
use Illuminate\Database\Schema\Blueprint;

// Explicit helper
$table->…;
NestedSetSchema::columns($table);

// Or Blueprint macros (registered by NestedSetServiceProvider)
$table->nestedSet();
$table->dropNestedSet();
```

## Model

```php
use Concept\Components\NestedSet\Concerns\HasNestedSet;
use Illuminate\Database\Eloquent\Model;

final class Category extends Model
{
    use HasNestedSet;
}
```

Use kalnoy APIs as usual: `appendToNode`, `insertAfterNode`, `descendants`, `ancestors`, `toTree()`, `fixTree()`, etc. Prefer transactions around structural changes.

## Display helpers

```php
use Concept\Components\NestedSet\Support\TreeLabel;

TreeLabel::indented($node->name, (int) $node->depth); // "— — Child"
TreeLabel::forSelect($node->name, (int) $node->depth); // "│  └─ Child" (for <select>)
```

Domain packages (`categories`, `menus`, …) sit on top of this trait — they do not reimplement tree maths.

## SortableJS (shared DnD vendor)

Tree UIs (categories, menus, …) share one Sortable build. Publish assets, then include the partial (domain keeps its own init script):

```bash
composer console component:publish-assets
```

```twig
{% include '@nested-set/sortable.twig' %}
```

Published URL: `nested_set.asset_base` (default `/components/nested-set/Sortable.min.js`).
