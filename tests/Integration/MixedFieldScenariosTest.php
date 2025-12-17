<?php

use Filtron\Enums\Comparison;
use Filtron\Enums\Type;
use Filtron\FieldConfig;
use Filtron\Filtron;
use Filtron\Tests\MockData\Simple\SimpleValueAppenderLoader;

it( 'tests filter chains with both regular and external fields', function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'category_id' => 'cat_1', 'status' => 'active'],
        ['id' => 2, 'name' => 'Product B', 'category_id' => 'cat_2', 'status' => 'inactive'],
        ['id' => 3, 'name' => 'Product C', 'category_id' => 'cat_1', 'status' => 'active'],
        ['id' => 4, 'name' => 'Product D', 'category_id' => 'cat_3', 'status' => 'active'],
    ];

    $configs = new \Filtron\Collections\FieldConfigCollection([
        \Filtron\FieldConfig::regular( 'name', 'name', Type::String ),
        \Filtron\FieldConfig::external(
            name: 'category_name',
            loader: new SimpleValueAppenderLoader( '_category' ),
            identifier: 'category_id',
            type: Type::String
        ),
    ]);

    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( 'status', Comparison::Equals, 'active' )  // Regular field
        ->where( 'category_name', Comparison::Contains, 'cat_1_category' )  // External field
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['id'] )
        ->toBe( 1 )
        ->and( $result[1]['id'] )
        ->toBe( 3 )
    ;
    // Items 1 and 3 have both active status and category_id=cat_1
} );

it( 'tests filter groups (AND, OR, XOR) with mixed field types', function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'category_id' => 'cat_1', 'status' => 'active'],
        ['id' => 2, 'name' => 'Product B', 'category_id' => 'cat_2', 'status' => 'inactive'],
        ['id' => 3, 'name' => 'Product C', 'category_id' => 'cat_1', 'status' => 'active'],
        ['id' => 4, 'name' => 'Product D', 'category_id' => 'cat_3', 'status' => 'active'],
    ];

    $configs = new \Filtron\Collections\FieldConfigCollection([
        \Filtron\FieldConfig::external(
            name: 'category_name',
            loader: new SimpleValueAppenderLoader( '_category' ),
            identifier: 'category_id',
            type: Type::String
        ),
    ]);

    // Test OR group with mixed field types
    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->orGroup( function ( $group ): void {
            $group->where( 'status', Comparison::Equals, 'inactive' );  // Regular field
            $group->where( 'category_name', Comparison::Contains, 'cat_1_category' );  // External field
        } )
        ->where( 'status', Comparison::Equals, 'active' )  // Regular field - this should filter further
        ->toArray()
    ;

    // Should return items that are active AND (either inactive OR in cat_1_category)
    // This means: item 3 (active AND in cat_1_category) - but wait, item 2 is inactive, not active
    // Actually: (status=inactive OR category_name contains cat_1_category) AND status=active
    // So: items that are active AND (in cat_1_category)
    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['id'] )
        ->toBe( 1 )
        ->and( $result[1]['id'] )
        ->toBe( 3 )
    ; // Items 1 and 3 are in cat_1_category and item 3 is active
} );

it( 'tests sorting by external fields (requires materialization)', function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'external_id' => 'value_30'],
        ['id' => 2, 'name' => 'Product B', 'external_id' => 'value_10'],
        ['id' => 3, 'name' => 'Product C', 'external_id' => 'value_20'],
    ];

    $configs = new \Filtron\Collections\FieldConfigCollection([
        \Filtron\FieldConfig::external(
            name: 'external_value',
            loader: new SimpleValueAppenderLoader( '_processed' ),
            identifier: 'external_id',
            type: Type::String
        ),
    ]);

    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( 'name', Comparison::Contains, 'Product' )  // Regular field filter
        ->orderBy( 'external_value' )  // Sort by external field
        ->toArray()
    ;

    // After processing: value_30 becomes value_30_processed, value_10 becomes value_10_processed, etc.
    // In alphabetical order: value_10_processed, value_20_processed, value_30_processed
    expect( $result )
        ->toHaveCount( 3 )
        ->and( $result[0]['id'] )
        ->toBe( 2 )
        ->and( $result[1]['id'] )
        ->toBe( 3 )
        ->and( $result[2]['id'] )
        ->toBe( 1 )
    ;
    // value_10_processed comes first alphabetically
    // value_20_processed comes second
    // value_30_processed comes last
} );

it( 'tests select() with external fields', function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'external_id' => 'ext_1'],
        ['id' => 2, 'name' => 'Product B', 'external_id' => 'ext_2'],
    ];

    $configs = new \Filtron\Collections\FieldConfigCollection([
        \Filtron\FieldConfig::external(
            name: 'external_field',
            loader: new SimpleValueAppenderLoader( '_loaded' ),
            identifier: 'external_id',
            type: Type::String
        ),
    ]);

    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( 'name', Comparison::Contains, 'Product' )
        ->select( 'id', 'name', 'external_field' )  // Select both regular and external fields
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0] )
        ->toHaveKeys( ['id', 'name', 'external_field'] )
        ->and( $result[0]['id'] )
        ->toBe( 1 )
        ->and( $result[0]['name'] )
        ->toBe( 'Product A' )
        ->and( $result[0]['external_field'] )
        ->toBe( 'ext_1_loaded' )
    ;
    // External loader result
} );

it( 'tests end-to-end external field resolution in complex queries', function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'category_id' => 'cat_1', 'price' => 100, 'external_rating_id' => 'rating_1'],
        ['id' => 2, 'name' => 'Product B', 'category_id' => 'cat_2', 'price' => 200, 'external_rating_id' => 'rating_2'],
        ['id' => 3, 'name' => 'Product C', 'category_id' => 'cat_1', 'price' => 150, 'external_rating_id' => 'rating_3'],
        ['id' => 4, 'name' => 'Product D', 'category_id' => 'cat_3', 'price' => 300, 'external_rating_id' => 'rating_4'],
    ];

    $configs = new \Filtron\Collections\FieldConfigCollection([
        \Filtron\FieldConfig::external(
            name: 'category_name',
            loader: new SimpleValueAppenderLoader( '_category' ),
            identifier: 'category_id',
            type: Type::String
        ),
        \Filtron\FieldConfig::external(
            name: 'rating',
            loader: new SimpleValueAppenderLoader( '_stars' ),
            identifier: 'external_rating_id',
            type: Type::String
        ),
    ]);

    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( 'price', Comparison::GreaterThan, 120 )  // Regular field filter
        ->where( 'category_name', Comparison::Contains, 'cat_1_category' )  // External field filter
        ->where( 'rating', Comparison::Contains, 'rating_3_stars' )  // External field filter
        ->select( 'id', 'name', 'price', 'category_name', 'rating' )  // Select mix of regular and external
        ->orderBy( 'price', 'desc' )  // Sort by regular field
        ->toArray()
    ;

    // Should return only item with id=3 (price > 120, category contains cat_1_category, rating matches)
    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['id'] )
        ->toBe( 3 )
        ->and( $result[0]['category_name'] )
        ->toBe( 'cat_1_category' )
        ->and( $result[0]['rating'] )
        ->toBe( 'rating_3_stars' )
    ;
} );
