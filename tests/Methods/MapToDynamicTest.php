<?php

declare( strict_types=1 );

use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\FieldConfig;
use Filtron\Filtron;
use Filtron\Tests\DataProviders\ProvidesTestDataTrait;

uses( ProvidesTestDataTrait::class );

test( 'mapToDynamic internally converts array config to FieldConfig and maintains field configs in Filtron instance', function (): void {
    $data = [
        ['user_id' => 123, 'profile' => ['name' => 'John']],
        ['user_id' => 456, 'profile' => ['name' => 'Jane']],
    ];

    $arrayConfig = [
        'id' => new FieldConfig(
            name: 'id',
            field: 'user_id.name',
            type: Type::Int,
        ),
        'name' => new FieldConfig(
            name: 'name',
            field: 'profile.name',
            type: Type::String,
        ),
    ];

    $filtron = Filtron::make( $data )->mapToDynamic( $arrayConfig );

    // The Filtron instance should have internal field configs after mapToDynamic
    $reflection = new ReflectionClass( $filtron );
    $fieldConfigsProperty = $reflection->getProperty( 'fieldConfigs' );
    $fieldConfigsProperty->setAccessible( true );
    $internalFieldConfigs = $fieldConfigsProperty->getValue( $filtron );

    expect( $internalFieldConfigs )
        ->toBeArray()
        ->toHaveCount( 2 )
        ->and( $internalFieldConfigs['id'] )
        ->toBeInstanceOf( FieldConfig::class )
        ->and( $internalFieldConfigs['name'] )
        ->toBeInstanceOf( FieldConfig::class )
        ->and( $internalFieldConfigs['id']->name )
        ->toBe( 'id' )
        ->and( $internalFieldConfigs['id']->field )
        ->toBe( 'user_id' )
        ->and( $internalFieldConfigs['id']->type )
        ->toBe( Type::Int )
        ->and( $internalFieldConfigs['name']->name )
        ->toBe( 'name' )
        ->and( $internalFieldConfigs['name']->field )
        ->toBe( 'profile.name' )
        ->and( $internalFieldConfigs['name']->type )
        ->toBe( Type::String )
    ;
} );

test( 'mapToDynamic works with regular field mapping using FieldConfig internally', function (): void {
    $data = [
        ['user_id' => 123, 'profile' => ['name' => 'John']],
        ['user_id' => 456, 'profile' => ['name' => 'Jane']],
    ];

    // Old array-based configuration
    $arrayConfig = [
        'id' => [
            'field' => 'user_id',
            'type' => 'int',
        ],
        'name' => [
            'field' => 'profile.name',
            'type' => 'string',
        ],
    ];

    $result = Filtron::make( $data )->mapToDynamic( $arrayConfig )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result[0] )
        ->toBeInstanceOf( stdClass::class )
        ->and( $result[0]->id )
        ->toBeInt()
        ->toBe( 123 )
        ->and( $result[0]->name )
        ->toBeString()
        ->toBe( 'John' )
        ->and( $result[1]->id )
        ->toBeInt()
        ->toBe( 456 )
        ->and( $result[1]->name )
        ->toBeString()
        ->toBe( 'Jane' )
    ;
} );

test( 'mapToDynamic works with required fields', function (): void {
    $data = [
        ['user_id' => 123, 'name' => 'John'],
        ['user_id' => 456], // Missing name
    ];

    $arrayConfig = [
        'id' => [
            'field' => 'user_id',
            'type' => 'int',
        ],
        'name' => [
            'field' => 'name',
            'type' => 'string',
            'required' => true,
        ],
    ];

    // When required field is missing and no default provided, property is skipped
    $result = Filtron::make( $data )->mapToDynamic( $arrayConfig )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result[0]->name )
        ->toBe( 'John' )
        ->and( property_exists( $result[1], 'name' ) )
        ->toBeFalse() // Property is skipped when missing required field has no default
    ;
} );

test( 'mapToDynamic works with default values', function (): void {
    $data = [
        ['user_id' => 123, 'name' => 'John'],
        ['user_id' => 456], // Missing name
    ];

    $arrayConfig = [
        'id' => [
            'field' => 'user_id',
            'type' => 'int',
        ],
        'name' => [
            'field' => 'name',
            'type' => 'string',
            'default' => 'Unknown',
        ],
    ];

    $result = Filtron::make( $data )->mapToDynamic( $arrayConfig )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result[0]->name )
        ->toBe( 'John' )
        ->and( $result[1]->name )
        ->toBe( 'Unknown' )
    ;
} );

test( 'mapToDynamic maintains backward compatibility with existing array config', function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'price' => '10.99'],
        ['id' => 2, 'name' => 'Product B', 'price' => '20.50'],
    ];

    $arrayConfig = [
        'productId' => [
            'field' => 'id',
            'type' => 'int',
        ],
        'productName' => [
            'field' => 'name',
            'type' => 'string',
            'trim' => true,
        ],
        'productPrice' => [
            'field' => 'price',
            'type' => 'float',
        ],
    ];

    $result = Filtron::make( $data )->mapToDynamic( $arrayConfig )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result[0]->productId )
        ->toBeInt()
        ->toBe( 1 )
        ->and( $result[0]->productName )
        ->toBeString()
        ->toBe( 'Product A' )
        ->and( $result[0]->productPrice )
        ->toBeFloat()
        ->toBe( 10.99 )
        ->and( $result[1]->productId )
        ->toBeInt()
        ->toBe( 2 )
        ->and( $result[1]->productName )
        ->toBeString()
        ->toBe( 'Product B' )
        ->and( $result[1]->productPrice )
        ->toBeFloat()
        ->toBe( 20.5 )
    ;
} );

test( 'mapToDynamic handles strict type validation', function (): void {
    $data = [
        ['id' => '123', 'name' => 'John'], // id is string but should be int
        ['id' => 456, 'name' => 'Jane'],
    ];

    $arrayConfig = [
        'id' => [
            'field' => 'id',
            'type' => 'int',
            'strict' => true,
        ],
        'name' => [
            'field' => 'name',
            'type' => 'string',
        ],
    ];

    $result = Filtron::make( $data )->mapToDynamic( $arrayConfig )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result[0]->id )
        ->toBeInt()
        ->toBe( 123 ) // Should be cast to int
        ->and( $result[1]->id )
        ->toBeInt()
        ->toBe( 456 )
    ;
} );

test( 'mapToDynamic handles error strategies', function (): void {
    $data = [
        ['user_id' => 123, 'name' => 'John'],
        ['user_id' => 456], // Missing name
    ];

    $arrayConfig = [
        'id' => [
            'field' => 'user_id',
            'type' => 'int',
        ],
        'name' => [
            'field' => 'name',
            'type' => 'string',
            'required' => true,
            'onError' => ErrorStrategy::UseDefault,
            'default' => 'Anonymous',
        ],
    ];

    $result = Filtron::make( $data )->mapToDynamic( $arrayConfig )->toArray();

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result[0]->name )
        ->toBe( 'John' )
        ->and( $result[1]->name )
        ->toBe( 'Anonymous' )
    ;
} );
