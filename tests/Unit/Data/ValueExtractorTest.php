<?php

declare( strict_types=1 );

namespace Filtron\Tests\Unit\Data;

use Filtron\Data\ValueExtractor;

test( description: 'get() with simple path', closure: function(): void {
    $data = [
        'user' => ['name' => 'John'],
        'active' => true,
    ];

    expect( value: ValueExtractor::get( item: $data, path: 'user.name' ) )
        ->toBe( expected: 'John' )
        ->and( value: ValueExtractor::get( item: $data, path: 'active' ) )
        ->toBeTrue()
    ;
} );

test( description: 'get() with nested path', closure: function(): void {
    $data = [
        'user' => [
            'address' => [
                'city' => 'Metropolis',
                'coordinates' => (object) ['lat' => 40.7128],
            ],
        ],
    ];

    expect( value: ValueExtractor::get( item: $data, path: 'user.address.city' ) )
        ->toBe( expected: 'Metropolis' )
        ->and(
            value: ValueExtractor::get(
                item: $data,
                path: 'user.address.coordinates.lat'
            )
        )
        ->toBe( expected: 40.7128 )
    ;
} );

test( description: 'get() with array indices', closure: function(): void {
    $data = [
        'users' => [
            ['name' => 'John'],
            ['name' => 'Jane'],
        ],
    ];

    expect( value: ValueExtractor::get( item: $data, path: 'users.0.name' ) )
        ->toBe( expected: 'John' )
        ->and( value: ValueExtractor::get( item: $data, path: 'users.1.name' ) )
        ->toBe( expected: 'Jane' )
    ;
} );

test( description: 'get() returns default for non-existent path', closure: function(): void {
    $data = ['user' => ['name' => 'John']];

    expect( value: ValueExtractor::get( item: $data, path: 'user.age' ) )
        ->toBeNull()
        ->and(
            value: ValueExtractor::get(
                item: $data,
                path: 'non.existent',
                default: 'default'
            )
        )
        ->toBe( expected: 'default' )
    ;
} );

test( description: 'get() with various default values', closure: function(): void {
    $data = ['user' => ['name' => 'John']];

    expect( value: ValueExtractor::get( item: $data, path: 'user.missing', default: 'default_string' ) )
        ->toBe( expected: 'default_string' )
        ->and(
            value: ValueExtractor::get(
                item: $data,
                path: 'user.missing',
                default: 42
            )
        )
        ->toBe( expected: 42 )
        ->and(
            value: ValueExtractor::get(
                item: $data,
                path: 'user.missing',
                default: []
            )
        )
        ->toBe( expected: [] )
        ->and(
            value: ValueExtractor::get(
                item: $data,
                path: 'user.missing',
                default: false
            )
        )
        ->toBeFalse()
        ->and(
            value: ValueExtractor::get(
                item: $data,
                path: 'user.missing',
                default: true
            )
        )
        ->toBeTrue()
        ->and(
            value: ValueExtractor::get(
                item: $data,
                path: 'user.missing',
                default: 0
            )
        )
        ->toBe( expected: 0 )
        ->and(
            value: ValueExtractor::get(
                item: $data,
                path: 'user.missing',
                default: ''
            )
        )
        ->toBe( expected: '' )
    ;
} );

test( description: 'get() with deeply nested non-existent paths', closure: function(): void {
    $data = [
        'level1' => [
            'level2' => [
                'level3' => 'value',
            ],
        ],
    ];

    expect( value: ValueExtractor::get( item: $data, path: 'level1.level2.level3' ) )
        ->toBe( expected: 'value' )
        ->and(
            value: ValueExtractor::get(
                item: $data,
                path: 'level1.level2.level4',
                default: 'missing'
            )
        )
        ->toBe( expected: 'missing' )
        ->and(
            value: ValueExtractor::get(
                item: $data,
                path: 'level1.level2.level3.level4',
                default: 'missing'
            )
        )
        ->toBe( expected: 'missing' )
        ->and(
            value: ValueExtractor::get(
                item: $data,
                path: 'level5.level6.level7',
                default: 'missing'
            )
        )
        ->toBe( expected: 'missing' )
    ;
} );

test( description: 'get() with object properties and default values', closure: function(): void {
    $obj = (object) ['user' => (object) ['name' => 'John']];

    expect( value: ValueExtractor::get( item: $obj, path: 'user.name' ) )
        ->toBe( expected: 'John' )
        ->and(
            value: ValueExtractor::get(
                item: $obj,
                path: 'user.age',
                default: 'default'
            )
        )
        ->toBe( expected: 'default' )
        ->and(
            value: ValueExtractor::get(
                item: $obj,
                path: 'profile.name',
                default: 'default'
            )
        )
        ->toBe( expected: 'default' )
    ;
} );

test( description: 'get() with empty path returns original item', closure: function(): void {
    $data = ['user' => ['name' => 'John']];

    expect( value: ValueExtractor::get( item: $data, path: '' ) )->toBe( expected: $data );
} );

test( description: 'getMany() extracts multiple fields', closure: function(): void {
    $data = [
        'user' => [
            'name' => 'John',
            'age' => 30,
            'address' => ['city' => 'Metropolis'],
        ],
        'active' => true,
    ];

    $result = ValueExtractor::getMany( item: $data, paths: [
        'username' => 'user.name',
        'userAge' => 'user.age',
        'city' => 'user.address.city',
        'status' => 'active',
        'missing' => 'non.existent',
    ] );

    expect( value: $result )->toBe( expected: [
        'username' => 'John',
        'userAge' => 30,
        'city' => 'Metropolis',
        'status' => true,
        'missing' => null,
    ] );
} );

test( description: 'getMany() with custom separator', closure: function(): void {
    $data = ['user' => ['name' => 'John']];

    $result = ValueExtractor::getMany(
        item: $data,
        paths: ['username' => 'user/name'],
        separator: '/'
    );

    expect( value: $result )->toBe( expected: ['username' => 'John'] );
} );
