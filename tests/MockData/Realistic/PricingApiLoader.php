<?php

declare( strict_types=1 );

namespace Filtron\Tests\MockData\Realistic;

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Support\FieldDataLoaderContext;

/**
 * Realistic mock implementation that simulates a pricing API service.
 *
 * This loader mimics a real-world scenario where prices are fetched from an external API
 * based on product IDs. It includes simulated network delays and realistic data structures.
 */
readonly class PricingApiLoader implements FieldDataLoaderInterface {

    /**
         * @param array<string, float> $priceMap
         * @param float                $delay    Simulated network delay in seconds (default 0.01 = 10ms)
         */
    public function __construct( private array $priceMap = [], private float $delay = 0.01 ) {}

    /**
     * Load a single price for the given product ID.
     *
     * @param mixed                  $value   Product ID
     * @param FieldDataLoaderContext $context Context data (not used in this implementation)
     *
     * @return mixed Price as float or null if not found
     */
    public function load( mixed $value, FieldDataLoaderContext $context ): mixed {
        // Simulate network delay
        usleep( (int) ( $this->delay * 1000000 ) );

        $productId = (string) $value;

        return $this->priceMap[$productId] ?? null;
    }

    /**
     * Load multiple prices in a batch operation.
     *
     * @param array<int, mixed>      $values  Array of product IDs
     * @param FieldDataLoaderContext $context Context data (not used in this implementation)
     *
     * @return array<int, mixed> Array of prices indexed by input array keys
     */
    public function loadBatch( array $values, FieldDataLoaderContext $context ): array {
        // Simulate network delay for batch operation (typically faster than individual calls)
        usleep( (int) ( $this->delay * 500000 ) ); // Half the delay for batch

        $results = [];

        foreach ( $values as $index => $value ) {
            $productId = (string) $value;
            $results[$index] = $this->priceMap[$productId] ?? null;
        }

        return $results;
    }
}
