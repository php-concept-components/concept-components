<?php declare(strict_types=1);

namespace Concept\Components\AdminCrud\Listing;

final class ListingView
{
    public function __construct(
        private readonly SortQuery $sort,
        private readonly ListFilterInterface $filter,
    ) {}

    public static function of(SortQuery $sort, ListFilterInterface $filter): self
    {
        return new self($sort, $filter);
    }

    /**
     * @return array{
     *     sort_column: string,
     *     sort_dir: string,
     *     filter: ListFilterInterface,
     *     filter_query: string
     * }
     */
    public function toArray(): array
    {
        return [
            'sort_column' => $this->sort->column,
            'sort_dir' => $this->sort->direction,
            'filter' => $this->filter,
            'filter_query' => http_build_query($this->filter->toQueryParams()),
        ];
    }
}
