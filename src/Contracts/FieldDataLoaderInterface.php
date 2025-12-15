<?php

declare( strict_types=1 );

namespace Filtron\Contracts;

use Exception;
use Filtron\Support\FieldDataLoaderContext;

/**
 * Contract for external data loaders that receive field data and context,
 * then load corresponding external data (from APIs, databases, caches, etc.).
 *
 * This interface enables Filtron to work with external data sources while
 * maintaining lazy evaluation and memory efficiency.
 */
interface FieldDataLoaderInterface {

    /**
         * Load single value for given identifier.
         *
         * @param mixed                  $value   Identifier value extracted from item using dot notation
         * @param FieldDataLoaderContext $context Context with field metadata
         *
         * @return mixed Loaded value or null
         *
         * @throws Exception on unrecoverable errors (handled by ErrorStrategy)
         */
    public function load( mixed $value, FieldDataLoaderContext $context ): mixed;

    /**
     * Optional: Load batch of values for multiple identifiers.
     * Implementations can omit this method; system falls back to individual load().
     *
     * @param array<int, mixed>      $values  Array of identifier values indexed by position
     * @param FieldDataLoaderContext $context Shared context for batch
     *
     * @return array<int, mixed> Results indexed by input array keys
     *
     * @throws Exception on unrecoverable errors
     */
    public function loadBatch( array $values, FieldDataLoaderContext $context ): array;
}
