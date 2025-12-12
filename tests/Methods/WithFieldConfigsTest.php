<?php

use Filtron\Contracts\ExternalDataLoaderInterface;
use Filtron\Enums\Comparison;
use Filtron\Filtron;
use Filtron\Support\LoaderRegistry;

// Mock loader for testing external fields
class WithFieldConfigsTest implements ExternalDataLoaderInterface {

    public function load( mixed $identifier ): mixed {
        // Simulate different prices based on product ID
        return match ( $identifier ) {
            1 => 99.99,
            2 => 149.50,
            3 => 75.25,
            default => 0.0
        };
    }

    public function loadBatch( array $identifiers ): array {
        $results = [];

        foreach ( $identifiers as $id ) {
            $results[$id] = $this->load( $id );
        }

        return $results;
    }
}

it( 'configures external field mappings with withFieldConfigs', function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
        ['id' => 2, 'name' => 'Product B'],
        ['id' => 3, 'name' => 'Product C'],
    ];

    $registry = new LoaderRegistry();
    $registry->registerLoader( 'price_loader', new WithFieldConfigsTest() );

    $fieldConfigs = [
        'price' => [
            'external' => true,
            'loader' => 'price_loader',
            'identifier' => 'id',
            'type' => 'float',
        ],
    ];

    $result = Filtron::make( $data )
        ->withFieldConfigs( $fieldConfigs, $registry )
        ->where( 'price', Comparison::GreaterThanOrEqual, 90.0 )
        ->toArray()
    ;

    // Should return products with prices >= 90.0 (Product A and B)
    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['name'] )
        ->toBe( 'Product A' )
        ->and( $result[1]['name'] )
        ->toBe( 'Product B' )
    ;
} );

it( 'supports mixed regular and external field filtering', function (): void {
    $data = [
        ['id' => 1, 'name' => 'iPhone', 'category' => 'electronics'],
        ['id' => 2, 'name' => 'Samsung', 'category' => 'electronics'],
        ['id' => 3, 'name' => 'Book', 'category' => 'books'],
    ];

    $registry = new LoaderRegistry();
    $registry->registerLoader( 'price_loader', new WithFieldConfigsTest() );

    $fieldConfigs = [
        'price' => [
            'external' => true,
            'loader' => 'price_loader',
            'identifier' => 'id',
            'type' => 'float',
        ],
    ];

    $result = Filtron::make( $data )
        ->withFieldConfigs( $fieldConfigs, $registry )
        ->where( 'category', Comparison::Equals, 'electronics' )
        ->where( 'price', Comparison::GreaterThanOrEqual, 100.0 )
        ->toArray()
    ;

    // Should return only Samsung (electronics category with price >= 100)
    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['name'] )
        ->toBe( 'Samsung' )
        ->and( $result[0]['category'] )
        ->toBe( 'electronics' )
    ;
} );

it( 'returns new instance without modifying original', function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
    ];

    $original = Filtron::make( $data );
    $configured = $original->withFieldConfigs( [] );

    // Original should not have field configs
    expect( $original->toArray() )
        ->toHaveCount( 1 )
        ->and( $configured->toArray() )
        ->toHaveCount( 1 )
    ;

    // Configured should have empty field configs
} );

it( 'uses default loader registry when not provided', function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
    ];

    $fieldConfigs = [
        'test_field' => [
            'field' => 'name',
            'type' => 'string',
        ],
    ];

    // Should not throw an exception even without explicit registry
    $result = Filtron::make( $data )
        ->withFieldConfigs( $fieldConfigs )
        ->where( 'test_field', Comparison::Equals, 'Product A' )
        ->toArray()
    ;

    expect( $result )->toHaveCount( 1 );
} );

it( 'works with pluck method using external fields', function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
        ['id' => 2, 'name' => 'Product B'],
    ];

    $registry = new LoaderRegistry();
    $registry->registerLoader( 'price_loader', new WithFieldConfigsTest() );

    $fieldConfigs = [
        'price' => [
            'external' => true,
            'loader' => 'price_loader',
            'identifier' => 'id',
            'type' => 'float',
        ],
    ];

    $result = Filtron::make( $data )
        ->withFieldConfigs( $fieldConfigs, $registry )
        ->pluck( 'price' )
        ->toArray()
    ;

    expect( $result )->toBe( [99.99, 149.50] );
} );

it( 'works with select method using external fields', function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
        ['id' => 2, 'name' => 'Product B'],
    ];

    $registry = new LoaderRegistry();
    $registry->registerLoader( 'price_loader', new WithFieldConfigsTest() );

    $fieldConfigs = [
        'price' => [
            'external' => true,
            'loader' => 'price_loader',
            'identifier' => 'id',
            'type' => 'float',
        ],
    ];

    $result = Filtron::make( $data )
        ->withFieldConfigs( $fieldConfigs, $registry )
        ->select( 'name', 'price' )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['name'] )
        ->toBe( 'Product A' )
        ->and( $result[0]['price'] )
        ->toBe( 99.99 )
        ->and( $result[1]['name'] )
        ->toBe( 'Product B' )
        ->and( $result[1]['price'] )
        ->toBe( 149.50 )
    ;
} );

it( 'works with orderBy method using external fields', function (): void {
    $data = [
        ['id' => 3, 'name' => 'Product C'],
        ['id' => 1, 'name' => 'Product A'],
        ['id' => 2, 'name' => 'Product B'],
    ];

    $registry = new LoaderRegistry();
    $registry->registerLoader( 'price_loader', new WithFieldConfigsTest() );

    $fieldConfigs = [
        'price' => [
            'external' => true,
            'loader' => 'price_loader',
            'identifier' => 'id',
            'type' => 'float',
        ],
    ];

    $result = Filtron::make( $data )
        ->withFieldConfigs( $fieldConfigs, $registry )
        ->orderBy( 'price', 'desc' )
        ->pluck( 'name' )
        ->toArray()
    ;

    // Should be ordered by price descending: Product B (149.50), Product A (99.99), Product C (75.25)
    expect( $result )->toBe( ['Product B', 'Product A', 'Product C'] );
} );
