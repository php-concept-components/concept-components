<?php declare(strict_types=1);

namespace Concept\Components\AdminCrud\Listing;

interface ListFilterInterface
{
    /**
     * @return array<string, string>
     */
    public function toQueryParams(): array;
}
