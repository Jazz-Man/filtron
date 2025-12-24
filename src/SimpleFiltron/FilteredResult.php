<?php

namespace Filtron\SimpleFiltron;

use JetBrains\PhpStorm\Deprecated;

#[Deprecated]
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
