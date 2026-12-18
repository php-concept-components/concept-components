<?php declare(strict_types=1);

namespace Concept\Components\NestedSet\Schema;

use Illuminate\Database\Schema\Blueprint;
use Kalnoy\Nestedset\NestedSet;

/** Thin Concept facade over Kalnoy nested-set column helpers. */
final class NestedSetSchema
{
    public const string FIELD_LFT = NestedSet::LFT;
    public const string FIELD_RGT = NestedSet::RGT;
    public const string FIELD_PARENT_ID = NestedSet::PARENT_ID;

    public static function columns(Blueprint $table): void
    {
        NestedSet::columns($table);
    }

    public static function dropColumns(Blueprint $table): void
    {
        NestedSet::dropColumns($table);
    }

    /**
     * @return list<string>
     */
    public static function defaultColumns(): array
    {
        /** @var list<string> */
        return NestedSet::getDefaultColumns();
    }
}
