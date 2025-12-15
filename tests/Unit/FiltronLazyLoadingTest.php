<?php

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Enums\Comparison;
use Filtron\FieldConfig;
use Filtron\Filtron;

// Track how many times the loader is called
$loadCallCount = 0;
$trackedLoader = new class implements FieldDataLoaderInterface {

    public int $callCount = 0;

    public function load( mixed $value, mixed $context ): mixed {
        ++$this->callCount;

        return $value.'_loaded';
    }

    public function loadBatch( array $values, mixed $context ): array {
        $results = [];

        foreach ( $values as $key => $value ) {
            ++$this->callCount;
            $results[$key] = $value.'_batch_loaded';
        }

        return $results;
    }
};

it( description: 'ensures loader invocation occurs within generator context (lazy loading)', closure: function () use ( $trackedLoader ): void {
    $data = [
        ['id' => 1, 'external_id' => 'ext_1'],
        ['id' => 2, 'external_id' => 'ext_2'],
        ['id' => 3, 'external_id' => 'ext_3'],
        ['id' => 4, 'external_id' => 'ext_4'],
        ['id' => 5, 'external_id' => 'ext_5'],
    ];

    $configs = [
        'external_field' => new FieldConfig(
            name: 'external_field',
            loader: $trackedLoader,
            identifier: 'external_id'
        ),
    ];

    // Create the query but don't iterate yet - loader should not be called
    $filtron = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( field: 'external_field', operator: Comparison::Contains, value: 'ext_3_loaded' )
    ;

    // Loader should not have been called yet
    expect( $trackedLoader->callCount )->toBe( 0 );

    // Now iterate to trigger the filter - loader should be called only for items that need evaluation
    $result = $filtron->toArray();

    // Loader should have been called for each item during iteration
    expect( $trackedLoader->callCount )
        ->toBeGreaterThan( 0 )
        ->and( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['id'] )
        ->toBe( 3 )
    ;
} );

it( description: 'loads external data only for items passing early filters', closure: function () use ( $trackedLoader ): void {
    $data = [
        ['id' => 1, 'status' => 'inactive', 'external_id' => 'ext_1'],
        ['id' => 2, 'status' => 'active', 'external_id' => 'ext_2'],  // This passes first filter
        ['id' => 3, 'status' => 'inactive', 'external_id' => 'ext_3'],
        ['id' => 4, 'status' => 'active', 'external_id' => 'ext_4'],  // This passes first filter
        ['id' => 5, 'status' => 'inactive', 'external_id' => 'ext_5'],
    ];

    $configs = [
        'external_field' => new FieldConfig(
            name: 'external_field',
            loader: $trackedLoader,
            identifier: 'external_id'
        ),
    ];

    // Reset call count
    $trackedLoader->callCount = 0;

    // Apply a filter that eliminates some items before the external field filter
    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( field: 'status', operator: Comparison::Equals, value: 'active' )  // This should filter out 3 of 5 items
        ->where( field: 'external_field', operator: Comparison::Contains, value: 'loaded' )  // External loader called only for remaining items
        ->toArray()
    ;

    // Loader should be called only for items that passed the first filter (ids 2 and 4)
    expect( $trackedLoader->callCount )
        ->toBe( 2 )
        ->and( $result )
        ->toHaveCount( 2 )
    ;
} );

it( description: 'does not call loaders during configuration time', closure: function () use ( $trackedLoader ): void {
    $data = [
        ['id' => 1, 'external_id' => 'ext_1'],
    ];

    $configs = [
        'external_field' => new FieldConfig(
            name: 'external_field',
            loader: $trackedLoader,
            identifier: 'external_id'
        ),
    ];

    // Reset call count
    $trackedLoader->callCount = 0;

    // Just configure - no iteration
    $filtron = Filtron::make( $data )->withFieldConfigs( $configs );

    expect( $trackedLoader->callCount )->toBe( 0 );

    // Now iterate with a where filter that will access the external field
    $result = $filtron
        ->where( field: 'external_field', operator: Comparison::Contains, value: 'ext_1_loaded' ) // This will trigger the loader
        ->toArray()
    ;

    // This should process the item and call the loader once for the single item
    expect( $trackedLoader->callCount )
        ->toBe( 1 )
        ->and( $result )
        ->toHaveCount( 1 )
    ;
} );

it( description: 'loader is only called when field is actually accessed', closure: function () use ( $trackedLoader ): void {
    $data = [
        ['id' => 1, 'external_id' => 'ext_1'],
        ['id' => 2, 'external_id' => 'ext_2'],
    ];

    $configs = [
        'external_field' => new FieldConfig(
            name: 'external_field',
            loader: $trackedLoader,
            identifier: 'external_id'
        ),
    ];

    // Reset call count
    $trackedLoader->callCount = 0;

    // Configure with field configs but filter on a field that doesn't use external loader
    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( field: 'id', operator: Comparison::Equals, value: 1 )  // This uses standard extraction, not external loader
        ->toArray()
    ;

    // Loader should not be called since external_field is not accessed
    expect( $trackedLoader->callCount )
        ->toBe( 0 )
        ->and( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['id'] )
        ->toBe( 1 )
    ;
} );
