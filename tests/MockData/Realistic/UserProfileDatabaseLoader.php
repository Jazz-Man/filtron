<?php

declare( strict_types=1 );

namespace Filtron\Tests\MockData\Realistic;

use Filtron\Contracts\FieldDataLoaderInterface;

/**
 * Realistic mock implementation that simulates a user profile database service.
 *
 * This loader mimics a real-world scenario where user profiles are fetched from a database
 * based on user IDs. It includes simulated database query delays and realistic data structures.
 */
class UserProfileDatabaseLoader implements FieldDataLoaderInterface {

    /**
         * @var array<string, array<string, mixed>>
         */
    private array $profileMap;

    /**
     * @var float Simulated database query delay in seconds
     */
    private float $delay;

    /**
     * @param array<string, array<string, mixed>> $profileMap
     * @param float                               $delay      Simulated database query delay in seconds (default 0.005 = 5ms)
     */
    public function __construct( array $profileMap = [], float $delay = 0.005 ) {
        $this->profileMap = $profileMap;
        $this->delay = $delay;
    }

    /**
     * Load a single user profile for the given user ID.
     *
     * @param mixed $value   User ID
     * @param mixed $context Context data (not used in this implementation)
     *
     * @return mixed Profile data as array or null if not found
     */
    public function load( mixed $value, mixed $context ): mixed {
        // Simulate database query delay
        usleep( (int) ( $this->delay * 1000000 ) );

        $userId = (string) $value;

        return $this->profileMap[$userId] ?? null;
    }

    /**
     * Load multiple user profiles in a batch operation.
     *
     * @param array<int, mixed> $values  Array of user IDs
     * @param mixed             $context Context data (not used in this implementation)
     *
     * @return array<int, mixed> Array of profile data indexed by input array keys
     */
    public function loadBatch( array $values, mixed $context ): array {
        // Simulate database query delay for batch operation (more efficient than individual queries)
        usleep( (int) ( $this->delay * 700000 ) ); // Slightly higher than single call but more efficient overall

        $results = [];

        foreach ( $values as $index => $value ) {
            $userId = (string) $value;
            $results[$index] = $this->profileMap[$userId] ?? null;
        }

        return $results;
    }
}
