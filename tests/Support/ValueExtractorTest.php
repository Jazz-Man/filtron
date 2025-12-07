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

test( 'get() with various default values', function (): void {
    $data = ['user' => ['name' => 'John']];

    expect( ValueExtractor::get( $data, 'user.missing', 'default_string' ) )->toBe( 'default_string' )
        ->and( ValueExtractor::get( $data, 'user.missing', 42 ) )->toBe( 42 )
        ->and( ValueExtractor::get( $data, 'user.missing', [] ) )->toBe( [] )
        ->and( ValueExtractor::get( $data, 'user.missing', false ) )->toBeFalse()
        ->and( ValueExtractor::get( $data, 'user.missing', true ) )->toBeTrue()
        ->and( ValueExtractor::get( $data, 'user.missing', 0 ) )->toBe( 0 )
        ->and( ValueExtractor::get( $data, 'user.missing', '' ) )->toBe( '' )
    ;
} );

test( 'get() with deeply nested non-existent paths', function (): void {
    $data = [
        'level1' => [
            'level2' => [
                'level3' => 'value'
            ]
        ]
    ];

    expect( ValueExtractor::get( $data, 'level1.level2.level3' ) )->toBe( 'value' )
        ->and( ValueExtractor::get( $data, 'level1.level2.level4', 'missing' ) )->toBe( 'missing' )
        ->and( ValueExtractor::get( $data, 'level1.level2.level3.level4', 'missing' ) )->toBe( 'missing' )
        ->and( ValueExtractor::get( $data, 'level5.level6.level7', 'missing' ) )->toBe( 'missing' )
    ;
} );

test( 'get() with object properties and default values', function (): void {
    $obj = (object) ['user' => (object) ['name' => 'John']];

    expect( ValueExtractor::get( $obj, 'user.name' ) )->toBe( 'John' )
        ->and( ValueExtractor::get( $obj, 'user.age', 'default' ) )->toBe( 'default' )
        ->and( ValueExtractor::get( $obj, 'profile.name', 'default' ) )->toBe( 'default' )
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

test( 'has() with object properties', function (): void {
    $obj = (object) [
        'user' => (object) [
            'name' => 'John',
            'address' => null,
            'nested' => (object) ['value' => 'test']
        ]
    ];

    expect( ValueExtractor::has( $obj, 'user.name' ) )->toBeTrue()
        ->and( ValueExtractor::has( $obj, 'user.address' ) )->toBeTrue()
        ->and( ValueExtractor::has( $obj, 'user.nested.value' ) )->toBeTrue()
        ->and( ValueExtractor::has( $obj, 'user.nonexistent' ) )->toBeFalse()
        ->and( ValueExtractor::has( $obj, 'user.nested.missing' ) )->toBeFalse()
        ->and( ValueExtractor::has( $obj, 'missing.deep.path' ) )->toBeFalse()
    ;
} );

test( 'has() with object properties using magic isset', function (): void {
    // Create a class that uses magic __isset and __get
    class TestMagicClass {
        private array $data = [
            'name' => 'John',
            'age' => 30
        ];

        public function __isset(string $name): bool {
            return isset($this->data[$name]);
        }

        public function __get(string $name) {
            return $this->data[$name] ?? null;
        }
    }

    $obj = new TestMagicClass();

    expect( ValueExtractor::has( $obj, 'name' ) )->toBeTrue()
        ->and( ValueExtractor::has( $obj, 'age' ) )->toBeTrue()
        ->and( ValueExtractor::has( $obj, 'nonexistent' ) )->toBeFalse()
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
