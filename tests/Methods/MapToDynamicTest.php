<?php

declare( strict_types=1 );

use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\FieldConfig;
use Filtron\Filtron;
use Filtron\Tests\DataProviders\ProvidesTestDataTrait;

uses( ProvidesTestDataTrait::class );

test(
    description: 'mapToDynamic internally converts array config to FieldConfig and maintains field configs in Filtron instance',
    closure: function (): void {
        $data = [
            ['user_id' => 123, 'profile' => ['name' => 'John']],
            ['user_id' => 456, 'profile' => ['name' => 'Jane']],
        ];

        $arrayConfig = [
            'id' => new FieldConfig(
                name: 'id',
                field: 'user_id',
                type: Type::Int,
            ),
            'name' => new FieldConfig(
                name: 'name',
                field: 'profile.name',
                type: Type::String,
            ),
        ];

        $filtron = Filtron::make( $data )
            ->mapToDynamic( $arrayConfig )
        ;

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
    }
);

test( description: 'mapToDynamic works with regular field mapping using FieldConfig', closure: function (): void {
    $data = [
        ['user_id' => 123, 'profile' => ['name' => 'John']],
        ['user_id' => 456, 'profile' => ['name' => 'Jane']],
    ];

    $arrayConfig = [
        'id' => new FieldConfig(
            name: 'id',
            field: 'user_id',
            type: Type::Int,
        ),
        'name' => new FieldConfig(
            name: 'name',
            field: 'profile.name',
            type: Type::String,
        ),
    ];

    $result = Filtron::make( $data )
        ->mapToDynamic( $arrayConfig )
        ->toArray()
    ;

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

test( description: 'mapToDynamic works with required fields', closure: function (): void {
    $data = [
        ['user_id' => 123, 'name' => 'John'],
        ['user_id' => 456], // Missing name
    ];

    $arrayConfig = [
        'id' => new FieldConfig(
            name: 'id',
            field: 'user_id',
            type: Type::Int,
        ),
        'name' => new FieldConfig(
            name: 'name',
            field: 'name',
            type: Type::String,
            required: true,
        ),
    ];

    // When required field is missing and no default provided, property is skipped
    $result = Filtron::make( $data )
        ->mapToDynamic( $arrayConfig )
        ->toArray()
    ;

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result[0]->name )
        ->toBe( 'John' )
        ->and( property_exists( object_or_class: $result[1], property: 'name' ) )
        ->toBeFalse() // Property is skipped when missing required field has no default
    ;
} );

test( description: 'mapToDynamic works with default values', closure: function (): void {
    $data = [
        ['user_id' => 123, 'name' => 'John'],
        ['user_id' => 456], // Missing name
    ];

    $arrayConfig = [
        'id' => new FieldConfig(
            name: 'id',
            field: 'user_id',
            type: Type::Int,
        ),
        'name' => new FieldConfig(
            name: 'name',
            field: 'name',
            type: Type::String,
            defaultValue: 'Unknown',
        ),
    ];

    $result = Filtron::make( $data )
        ->mapToDynamic( $arrayConfig )
        ->toArray()
    ;

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result[0]->name )
        ->toBe( 'John' )
        ->and( $result[1]->name )
        ->toBe( 'Unknown' )
    ;
} );

test( description: 'mapToDynamic works with trim and type casting using FieldConfig', closure: function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A  ', 'price' => '10.99'],  // name has trailing spaces
        ['id' => 2, 'name' => ' Product B', 'price' => '20.50'],   // name has leading space
    ];

    $arrayConfig = [
        'productId' => new FieldConfig(
            name: 'productId',
            field: 'id',
            type: Type::Int,
        ),
        'productName' => new FieldConfig(
            name: 'productName',
            field: 'name',
            type: Type::String,
            trim: true,  // Enable trim functionality
        ),
        'productPrice' => new FieldConfig(
            name: 'productPrice',
            field: 'price',
            type: Type::Float,
        ),
    ];

    $result = Filtron::make( $data )
        ->mapToDynamic( $arrayConfig )
        ->toArray()
    ;

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result[0]->productId )
        ->toBeInt()
        ->toBe( 1 )
        ->and( $result[0]->productName )
        ->toBeString()
        ->toBe( 'Product A' )  // Trailing spaces should be trimmed
        ->and( $result[0]->productPrice )
        ->toBeFloat()
        ->toBe( 10.99 )
        ->and( $result[1]->productId )
        ->toBeInt()
        ->toBe( 2 )
        ->and( $result[1]->productName )
        ->toBeString()
        ->toBe( 'Product B' )  // Leading space should be trimmed
        ->and( $result[1]->productPrice )
        ->toBeFloat()
        ->toBe( 20.5 )
    ;
} );

test( description: 'mapToDynamic handles strict type validation', closure: function (): void {
    $data = [
        ['id' => '123', 'name' => 'John'], // id is string but should be int
        ['id' => 456, 'name' => 'Jane'],
    ];

    $arrayConfig = [
        'id' => new FieldConfig(
            name: 'id',
            field: 'id',
            type: Type::Int,
            strict: true,
        ),
        'name' => new FieldConfig(
            name: 'name',
            field: 'name',
            type: Type::String,
        ),
    ];

    $result = Filtron::make( $data )
        ->mapToDynamic( $arrayConfig )
        ->toArray()
    ;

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

test( description: 'mapToDynamic handles error strategies with FieldConfig', closure: function (): void {
    $data = [
        ['user_id' => 123, 'name' => 'John'],
        ['user_id' => 456], // Missing name
    ];

    $arrayConfig = [
        'id' => new FieldConfig(
            name: 'id',
            field: 'user_id',
            type: Type::Int,
        ),
        'name' => new FieldConfig(
            name: 'name',
            field: 'name',
            type: Type::String,
            required: true,
            defaultValue: 'Anonymous',
            errorStrategy: ErrorStrategy::UseDefault,
        ),
    ];

    $result = Filtron::make( $data )
        ->mapToDynamic( $arrayConfig )
        ->toArray()
    ;

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result[0]->name )
        ->toBe( 'John' )
        ->and( $result[1]->name )
        ->toBe( 'Anonymous' )
    ;
} );
