<?php

namespace Filtron\Filtering;

use Filtron\Filtering\ComparisonEnum;
use Filtron\Exceptions\QueryException;

interface WhereInterface {

    /**
         * Filter items using field, operator, and value
         * Uses CallbackFilterIterator for SPL-based filtering.
         *
         * @param string $field Field name (supports dot notation)
         *
         * @throws QueryException
         */
    public function where( string $field, ComparisonEnum $operator, mixed $value = null ): self;
}
