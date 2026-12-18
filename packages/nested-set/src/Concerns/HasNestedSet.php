<?php declare(strict_types=1);

namespace Concept\Components\NestedSet\Concerns;

use Kalnoy\Nestedset\NodeTrait;

/**
 * Eloquent nested-set behaviour (insert / move / delete subtree, scopes).
 *
 * Requires Capsule with an Illuminate event dispatcher
 * (php-concept/extension-database-eloquent).
 *
 * Default columns: `_lft`, `_rgt`, `parent_id` — see NestedSetSchema.
 */
trait HasNestedSet
{
    use NodeTrait;
}
