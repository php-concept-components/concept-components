<?php declare(strict_types=1);

namespace Concept\Components\Tags\Support;

use Concept\Components\Tags\Models\Tag;

final class TagRules
{
    /**
     * Validation rules for store/update tag forms.
     *
     * @return array<string, list<string>>
     */
    public static function form(): array
    {
        return [
            Tag::FIELD_NAME => ['required', 'min:1', 'max:80'],
            Tag::FIELD_SLUG => ['nullable', 'max:100'],
            Tag::FIELD_ICON => ['nullable', 'max:80'],
            Tag::FIELD_COLOR => ['nullable', 'max:40'],
        ];
    }
}
