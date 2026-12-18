<?php declare(strict_types=1);

namespace Concept\Components\Categories\Http\Requests;

use Concept\Components\Categories\Dto\CategoryDto;
use Concept\Components\Categories\Models\Category;
use Concept\Extensions\FormRequest\Requests\FormRequest;

/** @extends FormRequest<CategoryDto> */
final class UpdateCategoryRequest extends FormRequest
{
    protected ?string $dtoClass = CategoryDto::class;

    public function rules(): array
    {
        return [
            Category::FIELD_NAME => ['required', 'min:2', 'max:120'],
            Category::FIELD_SLUG => ['nullable', 'max:160'],
            Category::FIELD_DESCRIPTION => ['nullable', 'max:500'],
            Category::FIELD_PARENT_ID => ['nullable', 'integer'],
        ];
    }
}
