<?php

namespace Filtron\NewMvp;

final readonly class FilteredResult {

    public function __construct(
        public int $totalPages,
        public array $data,
    ) {}
}
