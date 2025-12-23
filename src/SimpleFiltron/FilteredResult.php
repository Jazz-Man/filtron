<?php

namespace Filtron\SimpleFiltron;

class FilteredResult {

    public function __construct(
        public int $totalPages,
        public int $pageSize,
        public int $currentPage,
        public int $totalData,
        public int $filteredData,
        public array $data
    ) {}

}
