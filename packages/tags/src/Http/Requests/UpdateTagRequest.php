<?php declare(strict_types=1);

namespace Concept\Components\Tags\Http\Requests;

use Concept\Components\Tags\Dto\TagDto;
use Concept\Components\Tags\Support\TagRules;
use Concept\Extensions\FormRequest\Requests\FormRequest;

/** @extends FormRequest<TagDto> */
final class UpdateTagRequest extends FormRequest
{
    protected ?string $dtoClass = TagDto::class;

    public function rules(): array
    {
        return TagRules::form();
    }
}
