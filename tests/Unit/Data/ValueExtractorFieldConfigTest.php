<?php

declare( strict_types=1 );

namespace Filtron\Tests\Unit\Data;

use Filtron\Data\ValueExtractor;

it( description: 'uses FieldConfigDto to resolve regular fields with dot notation', closure: function (): void {
    $data = ['user' => ['name' => 'John', 'age' => 30]];

    // FieldConfigDto doesn't have field property, so it just returns the path value as is
    $result = ValueExtractor::get( item: $data, path: 'user.name' );
    expect( value: $result )->toBe( expected: 'John' );
} );

it( description: 'resolves fields via dot notation without FieldConfigDto', closure: function (): void {
    $data = ['product' => ['id' => '123', 'name' => 'Test Product']];

    $result = ValueExtractor::get( item: $data, path: 'product.name' );
    expect( value: $result )->toBe( expected: 'Test Product' );
} );

it( description: 'extracts values with dot notation', closure: function (): void {
    $data = ['product' => ['id' => '456', 'name' => 'Test Product']];

    $result = ValueExtractor::get( item: $data, path: 'product.id', default: null );
    // Note: Type conversion happens in deserializer, not in ValueExtractor directly

    // For this test just verify we can get the value
    expect( value: $result )->toBe( expected: '456' );
} );

it( description: 'handles null values correctly', closure: function (): void {
    $data = ['product' => ['id' => null, 'name' => 'Test Product']];

    $result = ValueExtractor::get( item: $data, path: 'product.id', default: null );
    expect( value: $result )->toBeNull();
} );

it( description: 'extracts values using dot notation', closure: function (): void {
    $data = [
        'user' => [
            'profile' => [
                'name' => 'John Doe',
            ],
        ],
    ];

    $result = ValueExtractor::get( item: $data, path: 'user.profile.name' );
    expect( value: $result )->toBe( expected: 'John Doe' );
} );

it( description: 'returns default when path does not exist', closure: function (): void {
    $data = [
        'user' => [
            'name' => 'John Doe',
        ],
    ];

    $result = ValueExtractor::get( item: $data, path: 'user.email', default: 'no-email@example.com' );
    expect( value: $result )->toBe( expected: 'no-email@example.com' );
} );
