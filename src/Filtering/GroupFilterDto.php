<?php

namespace Filtron\Filtering;

use Filtron\Filtering\ComparisonEnum;
use JetBrains\PhpStorm\Immutable;

#[Immutable]
readonly class GroupFilterDto {

    public function __construct(
        public string $field,
        public ComparisonEnum $comparison,
        public mixed $values = null
    ) {}
}
