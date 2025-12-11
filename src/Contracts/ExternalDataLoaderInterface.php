<?php

declare(strict_types=1);

namespace Filtron\Contracts;

/**
 * Interface for loading external data by identifier.
 *
 * Implementations can load data from any source: HTTP APIs, databases,
 * file systems, cache services, or any other external system.
 */
interface ExternalDataLoaderInterface
{
    /**
     * Load external data for a single identifier.
     *
     * @param mixed $identifier The identifier extracted from the item
     * @return mixed The resolved external data value
     * @throws \Exception If loading fails (caught by ValueExtractor)
     */
    public function load(mixed $identifier): mixed;

    /**
     * Load external data for multiple identifiers in batch (optional).
     *
     * @param array<int, mixed> $identifiers Array of identifiers
     * @return array<int, mixed> Array of resolved values indexed by identifier
     * @throws \Exception If batch loading fails
     */
    public function loadBatch(array $identifiers): array;
}