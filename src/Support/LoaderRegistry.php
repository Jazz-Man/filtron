<?php

declare(strict_types=1);

namespace Filtron\Support;

use Filtron\Contracts\ExternalDataLoaderInterface;
use Filtron\Exceptions\QueryException;

/**
 * Registry for managing named external data loaders.
 */
final class LoaderRegistry
{
    /**
     * Registered loaders indexed by name.
     * @var array<string, ExternalDataLoaderInterface|callable>
     */
    private array $loaders = [];

    /**
     * Batch size configuration per loader.
     * @var array<string, int>
     */
    private array $batchSizes = [];

    /**
     * Register a named loader.
     *
     * @param string $name Loader name for field configuration references
     * @param ExternalDataLoaderInterface|callable $loader Loader instance or callable
     * @param int $batchSize Optional batch size for this loader (default: 20)
     */
    public function registerLoader(
        string $name,
        ExternalDataLoaderInterface|callable $loader,
        int $batchSize = 20
    ): void {
        $this->loaders[$name] = $loader;
        $this->batchSizes[$name] = $batchSize;
    }

    /**
     * Get a registered loader by name.
     *
     * @param string $name Loader name
     * @return ExternalDataLoaderInterface|callable
     * @throws QueryException If loader not registered
     */
    public function getLoader(string $name): ExternalDataLoaderInterface|callable
    {
        if (!isset($this->loaders[$name])) {
            throw new QueryException("External data loader '$name' not registered");
        }

        return $this->loaders[$name];
    }

    /**
     * Check if loader is registered.
     */
    public function hasLoader(string $name): bool
    {
        return isset($this->loaders[$name]);
    }

    /**
     * Get batch size for a loader.
     *
     * @param string $name Loader name
     * @return int Batch size (default: 20)
     */
    public function getBatchSize(string $name): int
    {
        return $this->batchSizes[$name] ?? 20;
    }
}