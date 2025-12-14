<?php

use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\Exceptions\QueryException;
use Filtron\FieldConfig;
use Filtron\Support\ValueExtractor;
use Filtron\Tests\MockData\Simple\MockLoader;

it( 'uses FieldConfig to resolve regular fields with dot notation', function (): void {
    $data = ['user' => ['name' => 'John', 'age' => 30]];

    $config = new FieldConfig(
        name: 'user_name',
        field: 'user.name',
        type: Type::String
    );

    $result = ValueExtractor::get( $data, 'user.name', null, '.', $config );
    expect( $result )->toBe( 'John' );
} );

it( 'uses FieldConfig to resolve external fields with loader', function (): void {
    $data = ['product' => ['id' => '123', 'name' => 'Test Product']];

    $loader = new MockLoader();
    $config = new FieldConfig(
        name: 'external_name',
        loader: $loader,
        identifier: 'product.id'
    );

    $result = ValueExtractor::get( $data, 'external_name', null, '.', $config );
    expect( $result )->toBe( '123_loaded' );
} );

it( 'handles closure loaders in FieldConfig', function (): void {
    $data = ['product' => ['id' => '456', 'name' => 'Test Product']];

    $closureLoader = static fn ( mixed $value, mixed $context ): string => $value.'_closure_loaded';

    $config = new FieldConfig(
        name: 'closure_field',
        loader: $closureLoader,
        identifier: 'product.id'
    );

    $result = ValueExtractor::get( $data, 'closure_field', null, '.', $config );
    expect( $result )->toBe( '456_closure_loaded' );
} );

it( 'applies type validation when specified in FieldConfig', function (): void {
    $data = ['product' => ['id' => '789', 'count' => '5']];

    $closureLoader = function ( mixed $value, mixed $context ): string {
        return $value; // Returns string '789'
    };

    $config = new FieldConfig(
        name: 'typed_field',
        type: Type::Int,
        loader: $closureLoader,
        identifier: 'product.id'  // Should convert string '789' to int 789
    );

    $result = ValueExtractor::get( $data, 'typed_field', null, '.', $config );
    expect( $result )
        ->toBe( 789 )
        ->and( $result )
        ->toBeInt()
    ;
} );

it( 'applies error strategy when loader throws exception', function (): void {
    $data = ['product' => ['id' => 'error_id']];

    $failingLoader = function ( mixed $value, mixed $context ): string {
        throw new Exception( 'Loader failed' );
    };

    // Test with UseDefault strategy
    $config = new FieldConfig(
        name: 'failing_field',
        defaultValue: 'default_value',
        loader: $failingLoader,
        identifier: 'product.id',
        errorStrategy: ErrorStrategy::UseDefault
    );

    $result = ValueExtractor::get( $data, 'failing_field', null, '.', $config );
    expect( $result )->toBe( 'default_value' );

    // Test with Throw strategy
    $configThrow = new FieldConfig(
        name: 'failing_field',
        loader: $failingLoader,
        identifier: 'product.id',
        errorStrategy: ErrorStrategy::Throw
    );

    expect( static fn () => ValueExtractor::get( $data, 'failing_field', null, '.', $configThrow ) )
        ->toThrow( QueryException::class )
    ;
} );

it( 'extracts identifier value using dot notation', function (): void {
    $data = [
        'user' => [
            'profile' => [
                'external_id' => 'user_123',
            ],
        ],
    ];

    $loader = new MockLoader();
    $config = new FieldConfig(
        name: 'external_data',
        loader: $loader,
        identifier: 'user.profile.external_id'
    );

    $result = ValueExtractor::get( $data, 'external_data', null, '.', $config );
    expect( $result )->toBe( 'user_123_loaded' );
} );
