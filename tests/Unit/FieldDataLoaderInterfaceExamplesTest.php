<?php

use Filtron\Support\FieldDataLoaderContext;
use Filtron\Tests\MockData\Realistic\DatabaseUserLoader;

it( description: 'supports closure loader example from documentation', closure: static function (): void {
    // Example from the design: Simple API Loader (Closure)
    $pricingLoader = static function ( mixed $productId, FieldDataLoaderContext $context ): ?float {
        // Simulate API call
        return match ( $productId ) {
            'prod-123' => 29.99,
            'prod-456' => 49.99,
            default => null,
        };
    };

    $result = $pricingLoader( productId: 'prod-123', context: ['field' => 'price', 'item' => []] );
    expect( value: $result )->toBe( expected: 29.99 );

    $result2 = $pricingLoader( productId: 'invalid', context: ['field' => 'price', 'item' => []] );
    expect( value: $result2 )->toBeNull();
} );

it( description: 'supports database loader interface implementation', closure: static function (): void {
    $loader = new DatabaseUserLoader();

    $result = $loader->load( value: 1, context: ['field' => 'user_name'] );
    expect( value: $result )->toBe( expected: 'John Doe' );

    $result2 = $loader->load( value: 999, context: ['field' => 'user_name'] );
    expect( value: $result2 )->toBeNull();
} );

it( description: 'supports batch loading in interface implementation', closure: static function (): void {
    $loader = new DatabaseUserLoader();

    $results = $loader->loadBatch( values: [0 => 1, 1 => 2, 2 => 999], context: ['field' => 'user_name'] );
    expect( value: $results )->toBeArray()
        ->toHaveKey( key: 0, value: 'John Doe' )
        ->toHaveKey( key: 1, value: 'Jane Smith' )
        ->toHaveKey( key: 2, value: null )
    ;
} );
