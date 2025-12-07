<?php

declare( strict_types=1 );

use Filtron\Support\ValueExtractor;

test( 'get() with simple path', function (): void {
    $data = [
        'user' => ['name' => 'John'],
        'active' => true,
    ];

    expect( ValueExtractor::get( $data, 'user.name' ) )->toBe( 'John' )
        ->and( ValueExtractor::get( $data, 'active' ) )->toBeTrue()
    ;
} );

test( 'get() with nested path', function (): void {
    $data = [
        'user' => [
            'address' => [
                'city' => 'Metropolis',
                'coordinates' => (object) ['lat' => 40.7128],
            ],
        ],
    ];

    expect( ValueExtractor::get( $data, 'user.address.city' ) )->toBe( 'Metropolis' )
        ->and( ValueExtractor::get( $data, 'user.address.coordinates.lat' ) )->toBe( 40.7128 )
    ;
} );

test( 'get() with array indices', function (): void {
    $data = [
        'users' => [
            ['name' => 'John'],
            ['name' => 'Jane'],
        ],
    ];

    expect( ValueExtractor::get( $data, 'users.0.name' ) )->toBe( 'John' )
        ->and( ValueExtractor::get( $data, 'users.1.name' ) )->toBe( 'Jane' )
    ;
} );

test( 'get() returns default for non-existent path', function (): void {
    $data = ['user' => ['name' => 'John']];

    expect( ValueExtractor::get( $data, 'user.age' ) )->toBeNull()
        ->and( ValueExtractor::get( $data, 'non.existent', 'default' ) )->toBe( 'default' )
    ;
} );

test( 'get() with empty path returns original item', function (): void {
    $data = ['user' => ['name' => 'John']];

    expect( ValueExtractor::get( $data, '' ) )->toBe( $data );
} );

test( 'has() checks path existence', function (): void {
    $data = [
        'user' => [
            'name' => 'John',
            'address' => null,
        ],
    ];

    expect( ValueExtractor::has( $data, 'user.name' ) )->toBeTrue()
        ->and( ValueExtractor::has( $data, 'user.address' ) )->toBeTrue()
        ->and( ValueExtractor::has( $data, 'user.non.existent' ) )->toBeFalse()
        ->and( ValueExtractor::has( $data, 'user.address.street' ) )->toBeFalse()
        ->and( ValueExtractor::has( $data, '' ) )->toBeTrue()
    ;
} );

test( 'getMany() extracts multiple fields', function (): void {
    $data = [
        'user' => [
            'name' => 'John',
            'age' => 30,
            'address' => ['city' => 'Metropolis'],
        ],
        'active' => true,
    ];

    $result = ValueExtractor::getMany( $data, [
        'username' => 'user.name',
        'userAge' => 'user.age',
        'city' => 'user.address.city',
        'status' => 'active',
        'missing' => 'non.existent',
    ] );
    
    expect( $result )->toBe( [
        'username' => 'John',
        'userAge' => 30,
        'city' => 'Metropolis',
        'status' => true,
        'missing' => null,
    ] );
} );

test( 'getMany() with custom separator', function (): void {
    $data = ['user' => ['name' => 'John']];

    $result = ValueExtractor::getMany(
        $data,
        ['username' => 'user/name'],
        '/'
    );

    expect( $result )->toBe( ['username' => 'John'] );
} );

test( 'edge cases', function (): void {
    // With null value
    expect( ValueExtractor::get( ['user' => null], 'user.name' ) )
        ->toBeNull()
        ->and( ValueExtractor::has( ['user' => null], 'user.name' ) )
        ->toBeFalse()
        ->and( ValueExtractor::get( 'string', 'any.path' ) )
        ->toBeNull()
        ->and( ValueExtractor::has( 'string', 'any.path' ) )
        ->toBeFalse()
        ->and( ValueExtractor::get( [], 'any.path' ) )
        ->toBeNull()
        ->and( ValueExtractor::has( [], 'any.path' ) )
        ->toBeFalse()
    ;
} );
