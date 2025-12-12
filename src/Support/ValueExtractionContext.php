<?php

declare(strict_types=1);

namespace Filtron\Support;

/**
 * Context structure for external field resolution.
 *
 * @internal
 */
final readonly class ValueExtractionContext
{
    /**
     * @param array<string, array{
     *     field?: string,
     *     external?: bool,
     *     loader?: string|callable,
     *     identifier?: string,
     *     type?: string,
     *     required?: bool,
     *     default?: mixed,
     *     onError?: \Filtron\Enums\ErrorStrategy
     * }> $fieldConfigs Field configuration array
     * @param LoaderRegistry $loaderRegistry Registry for resolving named loaders
     */
    public function __construct(
        public array $fieldConfigs,
        public LoaderRegistry $loaderRegistry
    ) {
    }
}