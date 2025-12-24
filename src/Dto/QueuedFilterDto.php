<?php

namespace Filtron\Dto;

use Filtron\Enums\ComparisonEnum;

readonly class QueuedFilterDto {

    public function __construct(
        public string $field,
        public FieldConfigDto $fieldConfig,
        public ComparisonEnum $operator,
        public mixed $value = null
    ) {}

}
