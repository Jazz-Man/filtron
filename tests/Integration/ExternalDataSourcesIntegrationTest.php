<?php

use Filtron\Enums\Comparison;
use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\FieldConfig;
use Filtron\Filtron;
use Filtron\Tests\MockData\Simple\SimpleFailingLoader;
use Filtron\Tests\MockData\Simple\SimpleValueAppenderLoader;

it( 'works with a complete end-to-end example', function (): void {
    // Sample data
    $data = [
        ['id' => 1, 'name' => 'Product A', 'category_id' => 'cat_1', 'status' => 'active'],
        ['id' => 2, 'name' => 'Product B', 'category_id' => 'cat_2', 'status' => 'inactive'],
        ['id' => 3, 'name' => 'Product C', 'category_id' => 'cat_1', 'status' => 'active'],
    ];

    // Create field configurations
    $configs = new \Filtron\Collections\FieldConfigCollection([
        \Filtron\FieldConfig::regular(
            name: 'name',
            field: 'name',
            type: Type::String
        ),
        \Filtron\FieldConfig::external(
            name: 'category_name',
            loader: new SimpleValueAppenderLoader( '_category' ),
            identifier: 'category_id',
            type: Type::String
        ),
        \Filtron\FieldConfig::external(
            name: 'processed_name',
            loader: new SimpleValueAppenderLoader( '_processed' ),
            identifier: 'name',
            type: Type::String
        ),
    ]);

    // Apply filters using both regular and external fields
    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( 'status', Comparison::Equals, 'active' )  // Regular field filter
        ->where( 'category_name', Comparison::Contains, 'cat_1_category' )  // External field filter
        ->where( 'processed_name', Comparison::Contains, 'Product A_processed' )  // External field filter (only first item)
        ->toArray()
    ;

    // Should return only the first item that matches all conditions
    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['id'] )
        ->toBe( 1 )
        ->and( $result[0]['name'] )
        ->toBe( 'Product A' )
    ;
} );

it( 'handles error strategies in complex queries', function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'external_id' => 'valid_1'],
        ['id' => 2, 'name' => 'Product B', 'external_id' => 'fail_2'], // This will cause loader to fail
        ['id' => 3, 'name' => 'Product C', 'external_id' => 'valid_3'],
    ];

    $configs = new \Filtron\Collections\FieldConfigCollection([
        \Filtron\FieldConfig::external(
            name: 'working_field',
            loader: new SimpleValueAppenderLoader( '_ok' ),
            identifier: 'external_id',
            type: Type::String
        ),
        \Filtron\FieldConfig::external(
            name: 'failing_field',
            loader: new SimpleFailingLoader(),
            identifier: 'external_id',
            defaultValue: 'default_value',
            errorStrategy: ErrorStrategy::UseDefault
        ),
    ]);

    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( 'failing_field', Comparison::Equals, 'default_value' )  // Should match all items
        ->toArray()
    ;

    expect( $result )->toHaveCount( 3 );
} );

it( 'supports mixed regular, external, and non-configured fields', function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'external_id' => 'ext_1'],
        ['id' => 2, 'name' => 'Product B', 'external_id' => 'ext_2'],
        ['id' => 3, 'name' => 'Product C', 'external_id' => 'ext_3'],
    ];

    $configs = new \Filtron\Collections\FieldConfigCollection([
        \Filtron\FieldConfig::external(
            name: 'external_field',
            loader: new SimpleValueAppenderLoader( '_loaded' ),
            identifier: 'external_id',
            type: Type::String
        ),
        // No config for 'name' field, will use standard extraction
    ]);

    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( 'id', Comparison::LesserThan, 3 )  // No config, standard extraction
        ->where( 'name', Comparison::Contains, 'Product' )  // No config, standard extraction
        ->where( 'external_field', Comparison::Contains, 'ext_1_loaded' )  // External field, should match only first
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['id'] )
        ->toBe( 1 )
    ;
} );
