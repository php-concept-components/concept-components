<?php declare(strict_types=1);

namespace Concept\Components\Categories\Http\Requests;

use Concept\Components\Categories\Dto\MoveCategoryDto;
use Concept\Extensions\FormRequest\Requests\FormRequest;

/** @extends FormRequest<MoveCategoryDto> */
final class MoveCategoryRequest extends FormRequest
{
    protected ?string $dtoClass = MoveCategoryDto::class;

    public function rules(): array
    {
        return [
            'id' => ['required', 'integer'],
            'position' => ['required', 'in:inside,before,after,root'],
            'target_id' => ['nullable', 'integer'],
        ];
    }
}
