<?php

declare( strict_types=1 );

namespace Filtron\Tests\MockData\Realistic;

use Filtron\Contracts\FieldDataLoaderInterface;

/**
 * Realistic mock implementation that simulates a product inventory cache service.
 *
 * This loader mimics a real-world scenario where inventory levels are fetched from a cache
 * based on product IDs. It includes simulated cache access delays and realistic data structures.
 */
class InventoryCacheLoader implements FieldDataLoaderInterface {

    /**
         * @var array<string, int>
         */
    private array $inventoryMap;

    /**
     * @var float Simulated cache access delay in seconds
     */
    private float $delay;

    /**
     * @param array<string, int> $inventoryMap
     * @param float              $delay        Simulated cache access delay in seconds (default 0.001 = 1ms)
     */
    public function __construct( array $inventoryMap = [], float $delay = 0.001 ) {
        $this->inventoryMap = $inventoryMap;
        $this->delay = $delay;
    }

    /**
     * Load a single inventory level for the given product ID.
     *
     * @param mixed $value   Product ID
     * @param mixed $context Context data (not used in this implementation)
     *
     * @return mixed Inventory level as integer or null if not found
     */
    public function load( mixed $value, mixed $context ): mixed {
        // Simulate cache access delay
        usleep( (int) ( $this->delay * 1000000 ) );

        $productId = (string) $value;

        return $this->inventoryMap[$productId] ?? null;
    }

    /**
     * Load multiple inventory levels in a batch operation.
     *
     * @param array<int, mixed> $values  Array of product IDs
     * @param mixed             $context Context data (not used in this implementation)
     *
     * @return array<int, mixed> Array of inventory levels indexed by input array keys
     */
    public function loadBatch( array $values, mixed $context ): array {
        // Simulate cache access delay for batch operation
        usleep( (int) ( $this->delay * 300000 ) ); // Even more efficient for batch

        $results = [];

        foreach ( $values as $index => $value ) {
            $productId = (string) $value;
            $results[$index] = $this->inventoryMap[$productId] ?? null;
        }

        return $results;
    }
}
