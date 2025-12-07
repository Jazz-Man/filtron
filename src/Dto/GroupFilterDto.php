<?php

namespace Filtron\Dto;

use Filtron\Enums\Comparison;
use JetBrains\PhpStorm\Immutable;

#[Immutable]
readonly class GroupFilterDto {

    public function __construct(
        public string $field,
        public Comparison $comparison,
        public mixed $values = null
    ) {}
}
