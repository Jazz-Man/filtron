<?php

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\ComparisonEnum;
use Filtron\Enums\TypeEnum;
use Filtron\Filtron;

it( description: 'integrates FieldConfigDto lookup in where method with regular fields', closure: function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'price' => 10.0],
        ['id' => 2, 'name' => 'Product B', 'price' => 20.0],
        ['id' => 3, 'name' => 'Product C', 'price' => 30.0],
    ];

    $configs = new FieldConfigCollection([
        new FieldConfigDto( name: 'name', type: TypeEnum::String ),
        new FieldConfigDto( name: 'price', type: TypeEnum::Float ),
    ]);

    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( field: 'name', operator: ComparisonEnum::Contains, value: 'Product' )
        ->where( field: 'price', operator: ComparisonEnum::GreaterThan, value: 15.0 )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 2 )
        ->and( $result[0]['id'] )
        ->toBe( 2 )
        ->and( $result[1]['id'] )
        ->toBe( 3 )
    ;
} );

it( description: 'falls back to standard ValueExtractor when no FieldConfigDto exists', closure: function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
        ['id' => 2, 'name' => 'Product B'],
    ];

    $configs = new FieldConfigCollection([
        new FieldConfigDto( name: 'name', type: TypeEnum::String ),
        // No config for 'id' field
    ]);

    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( field: 'id', operator: ComparisonEnum::Equals, value: 2 ) // Uses standard dot notation
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['id'] )
        ->toBe( 2 )
    ;
} );

it( description: 'validates fields according to FieldConfigDto rules', closure: function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'active' => true],
        ['id' => 2, 'name' => 'Product B', 'active' => false],
        ['id' => 3, 'name' => 'Product C', 'active' => 'invalid_type'],
    ];

    $configs = new FieldConfigCollection([
        new FieldConfigDto( name: 'id', type: TypeEnum::Int ),
        new FieldConfigDto( name: 'name', type: TypeEnum::String ),
        new FieldConfigDto( name: 'active', type: TypeEnum::Bool ),
    ]);

    // Test filtering by boolean field
    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( field: 'active', operator: ComparisonEnum::Equals, value: true )
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['id'] )
        ->toBe( 1 )
    ;
} );

it( description: 'supports validation and filtering with FieldConfigDto in same query', closure: function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A', 'price' => 10.99],
        ['id' => 2, 'name' => 'Product B', 'price' => 19.99],
        ['id' => 3, 'name' => 'Product C', 'price' => 29.99],
    ];

    $configs = new FieldConfigCollection([
        new FieldConfigDto( name: 'id', type: TypeEnum::Int ),
        new FieldConfigDto( name: 'name', type: TypeEnum::String ),
        new FieldConfigDto( name: 'price', type: TypeEnum::Float ),
    ]);

    $result = Filtron::make( $data )
        ->withFieldConfigs( $configs )
        ->where( field: 'name', operator: ComparisonEnum::Contains, value: 'Product' )  // Regular field
        ->where( field: 'id', operator: ComparisonEnum::LesserThan, value: 3 )        // No specific config needed
        ->where( field: 'price', operator: ComparisonEnum::LesserThan, value: 15.0 )  // Using typed field - only id=1 matches
        ->toArray()
    ;

    expect( $result )
        ->toHaveCount( 1 )
        ->and( $result[0]['id'] )
        ->toBe( 1 )
    ;
} );
