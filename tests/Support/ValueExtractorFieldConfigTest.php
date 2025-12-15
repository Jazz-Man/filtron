<?php

use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\Exceptions\QueryException;
use Filtron\FieldConfig;
use Filtron\Support\FieldDataLoaderContext;
use Filtron\Support\ValueExtractor;
use Filtron\Tests\MockData\Simple\MockLoader;

it( description: 'uses FieldConfig to resolve regular fields with dot notation', closure: function (): void {
    $data = ['user' => ['name' => 'John', 'age' => 30]];

    $config = new FieldConfig(
        name: 'user_name',
        field: 'user.name',
        type: Type::String
    );

    $result = ValueExtractor::get( item: $data, path: 'user.name', fieldConfig: $config );
    expect( value: $result )->toBe( expected: 'John' );
} );

it( description: 'uses FieldConfig to resolve external fields with loader', closure: function (): void {
    $data = ['product' => ['id' => '123', 'name' => 'Test Product']];

    $loader = new MockLoader();
    $config = new FieldConfig(
        name: 'external_name',
        loader: $loader,
        identifier: 'product.id'
    );

    $result = ValueExtractor::get( item: $data, path: 'external_name', fieldConfig: $config );
    expect( value: $result )->toBe( expected: '123_loaded' );
} );

it( description: 'handles closure loaders in FieldConfig', closure: function (): void {
    $data = ['product' => ['id' => '456', 'name' => 'Test Product']];

    $closureLoader = static fn ( mixed $value, FieldDataLoaderContext $context ): string => $value.'_closure_loaded';

    $config = new FieldConfig(
        name: 'closure_field',
        loader: $closureLoader,
        identifier: 'product.id'
    );

    $result = ValueExtractor::get( item: $data, path: 'closure_field', fieldConfig: $config );
    expect( value: $result )->toBe( expected: '456_closure_loaded' );
} );

it( description: 'applies type validation when specified in FieldConfig', closure: function (): void {
    $data = ['product' => ['id' => '789', 'count' => '5']];

    $closureLoader = function ( mixed $value, FieldDataLoaderContext $context ): string {
        return $value; // Returns string '789'
    };

    $config = new FieldConfig(
        name: 'typed_field',
        type: Type::Int,
        loader: $closureLoader,
        identifier: 'product.id'  // Should convert string '789' to int 789
    );

    $result = ValueExtractor::get( item: $data, path: 'typed_field', fieldConfig: $config );
    expect( value: $result )
        ->toBe( expected: 789 )
        ->and( value: $result )
        ->toBeInt()
    ;
} );

it( description: 'applies error strategy when loader throws exception', closure: function (): void {
    $data = ['product' => ['id' => 'error_id']];

    $failingLoader = function ( mixed $value, FieldDataLoaderContext $context ): string {
        throw new Exception( message: 'Loader failed' );
    };

    // Test with UseDefault strategy
    $config = new FieldConfig(
        name: 'failing_field',
        defaultValue: 'default_value',
        loader: $failingLoader,
        identifier: 'product.id',
        errorStrategy: ErrorStrategy::UseDefault
    );

    $result = ValueExtractor::get( item: $data, path: 'failing_field', fieldConfig: $config );
    expect( value: $result )->toBe( expected: 'default_value' );

    // Test with Throw strategy
    $configThrow = new FieldConfig(
        name: 'failing_field',
        loader: $failingLoader,
        identifier: 'product.id',
        errorStrategy: ErrorStrategy::Throw
    );

    expect( value: static fn () => ValueExtractor::get(
        item: $data,
        path: 'failing_field',
        fieldConfig: $configThrow
    ) )
        ->toThrow( exception: QueryException::class )
    ;
} );

it( description: 'extracts identifier value using dot notation', closure: function (): void {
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

    $result = ValueExtractor::get( item: $data, path: 'external_data', fieldConfig: $config );
    expect( value: $result )->toBe( expected: 'user_123_loaded' );
} );
