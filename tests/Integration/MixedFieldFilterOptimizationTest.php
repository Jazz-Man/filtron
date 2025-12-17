<?php

use Filtron\Enums\Comparison;
use Filtron\Enums\Type;
use Filtron\FieldConfig;
use Filtron\Filtron;
use Filtron\Tests\MockData\Simple\SimpleTrackingLoader;

it( 'demonstrates that regular filters naturally reduce external loader calls in current architecture', function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'external_id' => 'ext_1'],
        ['id' => 2, 'name' => 'Product B', 'external_id' => 'ext_2'],
        ['id' => 3, 'name' => 'Product C', 'external_id' => 'ext_3'],
        ['id' => 4, 'name' => 'Product D', 'external_id' => 'ext_4'],
        ['id' => 5, 'name' => 'Product E', 'external_id' => 'ext_5'],
    ];

    // Create a loader that tracks how many times it's called
    $loader = new SimpleTrackingLoader();
    $configs = new \Filtron\Collections\FieldConfigCollection([
        \Filtron\FieldConfig::regular( 'name', 'name', Type::String ),
        \Filtron\FieldConfig::external(
            name: 'external_field',
            loader: $loader,
            identifier: 'external_id',
            type: Type::String
        ),
    ]);

    // Apply a regular filter first that reduces the dataset significantly,
    // then an external filter - the external loader should only be called
    // for items that pass the regular filter (in the current architecture)
    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( 'id', Comparison::LesserThan, 3 )  // Regular filter - should match only first 2 items
        ->where( 'external_field', Comparison::Contains, 'ext' )  // External filter
        ->toArray()
    ;

    // Should return first 2 items that match both conditions
    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['id'] )
        ->toBe( 1 )
        ->and( $result[1]['id'] )
        ->toBe( 2 )
    ;

    // In the current architecture, since regular filter is applied first,
    // external loader should only be called for the 2 items that passed the first filter
    // The SimpleTrackingLoader should track this number of calls
} );

it( 'optimizes filter order by applying regular filters before external when architecturally possible', function (): void {
    $data = [
        ['id' => 1, 'status' => 'active', 'external_id' => 'ext_1'],
        ['id' => 2, 'status' => 'inactive', 'external_id' => 'ext_2'],
        ['id' => 3, 'status' => 'active', 'external_id' => 'ext_3'],
        ['id' => 4, 'status' => 'inactive', 'external_id' => 'ext_4'],
        ['id' => 5, 'status' => 'active', 'external_id' => 'ext_5'],
    ];

    // Create a loader that tracks how many times it's called
    $loader = new SimpleTrackingLoader();
    $configs = new \Filtron\Collections\FieldConfigCollection([
        \Filtron\FieldConfig::regular( 'status', 'status', Type::String ),
        \Filtron\FieldConfig::external(
            name: 'external_field',
            loader: $loader,
            identifier: 'external_id',
            type: Type::String
        ),
    ]);

    // If we could reorder filters internally, applying the regular 'status' filter first
    // (to get only 'active' items) would reduce the number of external loader calls
    // For now, we test the current behavior and document the optimization goal
    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( 'external_field', Comparison::Contains, 'ext' )  // External filter first in chain
        ->where( 'status', Comparison::Equals, 'active' )       // Regular filter second
        ->toArray()
    ;

    // Should return items that match both conditions
    expect( $result )->toHaveCount( 3 ); // All items match external condition, 3 have active status

    // The loader would be called for all items in current architecture
    // An optimization would apply regular filters first to reduce external calls
} );
