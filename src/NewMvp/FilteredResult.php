<?php

namespace Filtron\NewMvp;

final readonly class FilteredResult {

    public function __construct(
        public int $currentPage,
        public int $totalPages,
        public int $totalItems,
        public int $pageSize,
        public int $offset,
        public bool $hasPrevious,
        public bool $hasNext,
        public ?int $previousPage,
        public ?int $nextPage,
        public int $itemsOnPage,
        public int $fromItem,
        public int $toItem,
        public iterable $data,
    ) {}
}
