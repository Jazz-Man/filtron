<?php

declare( strict_types=1 );

namespace Filtron\Tests;

use Filtron\Filtron;

trait ProvidesTestData {

    /**
         * Provides a simple collection with names and ages.
         */
    protected function getNamesAgesCollection(): Filtron {
        return Filtron::make( [
            ['name' => 'John', 'age' => 25, 'email' => 'john@example.com', 'score' => 85.5, 'active' => true],
            ['name' => 'Jane', 'age' => 30, 'email' => 'jane@yahoo.com', 'score' => 92.0, 'active' => false],
            ['name' => 'Bob', 'age' => 17, 'email' => 'bob@gmail.com', 'score' => 78, 'active' => true],
            ['name' => 'Alice', 'age' => 35, 'email' => 'alice@hotmail.com', 'score' => 95.0, 'active' => false],
        ] );
    }

    /**
     * Provides a collection with null and non-null values.
     */
    protected function getNullCollection(): Filtron {
        return Filtron::make( [
            ['name' => 'John', 'age' => 25, 'nullable' => null],
            ['name' => 'Jane', 'age' => 30, 'nullable' => 'value'],
            ['name' => 'Bob', 'age' => 35, 'nullable' => null],
            ['name' => 'Alice', 'age' => 40, 'nullable' => 'another'],
        ] );
    }

    /**
     * Provides a collection with nested structures.
     */
    protected function getNestedCollection(): Filtron {
        return Filtron::make( [
            ['user' => ['name' => 'John', 'age' => 25], 'address' => ['city' => 'New York']],
            ['user' => ['name' => 'Jane', 'age' => 30], 'address' => ['city' => 'Los Angeles']],
            ['user' => ['name' => 'Bob', 'age' => 35], 'address' => ['city' => 'Yorkshire']],
            ['user' => ['name' => 'Alice', 'age' => 40], 'address' => ['city' => 'California']],
        ] );
    }

    /**
     * Provides a collection with numeric values for testing.
     */
    protected function getNumericCollection(): Filtron {
        return Filtron::make( [
            ['id' => 1, 'value' => 10, 'float_value' => 10.5, 'numeric_str' => '22'],
            ['id' => 2, 'value' => 20, 'float_value' => 20.7, 'numeric_str' => '33.5'],
            ['id' => 3, 'value' => 30, 'float_value' => 30.2, 'numeric_str' => 'not_numeric'],
            ['id' => 4, 'value' => 40, 'float_value' => 40.8, 'numeric_str' => '44'],
        ] );
    }

    /**
     * Provides a collection with strings for testing.
     */
    protected function getStringCollection(): Filtron {
        return Filtron::make( [
            ['name' => 'John', 'email' => 'john@example.com', 'city' => 'New York'],
            ['name' => 'Jane', 'email' => 'jane@yahoo.com', 'city' => 'Los Angeles'],
            ['name' => 'Bob', 'email' => 'bob@gmail.com', 'city' => 'Yorkshire'],
            ['name' => 'Alice', 'email' => 'alice@hotmail.com', 'city' => 'California'],
        ] );
    }

    /**
     * Provides a collection with nested arrays for testing flatten.
     */
    protected function getNestedArraysCollection(): Filtron {
        return Filtron::make( [
            [1, 2],
            [3, 4],
            [5, 6],
        ] );
    }

    /**
     * Provides a collection with deeply nested arrays for testing flatten.
     */
    protected function getDeepNestedArraysCollection(): Filtron {
        return Filtron::make( [
            [1, [2, 3]],
            [4, [5, 6]],
            [7, 8],
        ] );
    }

    /**
     * Provides a simple collection with names for testing basic methods.
     */
    protected function getSimpleNamesCollection(): Filtron {
        return Filtron::make( [
            ['name' => 'John'],
            ['name' => 'Jane'],
        ] );
    }

    /**
     * Provides a collection with nested arrays for testing flatMap.
     */
    protected function getNestedItemsCollection(): Filtron {
        return Filtron::make( [
            ['items' => [1, 2]],
            ['items' => [3, 4]],
        ] );
    }

    /**
     * Provides a simple numeric array collection for testing skip/take/limit/offset.
     */
    protected function getNumericArrayCollection(): Filtron {
        return Filtron::make( [1, 2, 3, 4, 5] );
    }

    /**
     * Provides an empty collection for testing isEmpty.
     */
    protected function getEmptyCollection(): Filtron {
        return Filtron::make( [] );
    }

    /**
     * Provides a single item collection for testing isNotEmpty.
     */
    protected function getSingleItemCollection(): Filtron {
        return Filtron::make( [1] );
    }

    /**
     * Provides a small array collection for testing resolveIterator.
     */
    protected function getSmallArrayCollection(): Filtron {
        return Filtron::make( [1, 2, 3] );
    }
}
