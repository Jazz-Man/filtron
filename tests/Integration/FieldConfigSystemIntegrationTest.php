<?php

use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;

// Test creating field configurations with various types and validation rules
it( 'creates field configurations with various types and validation rules', static function (): void {
    // String type field config
    $stringField = new FieldConfigDto(
        name: 'name',
        type: TypeEnum::String,
        required: true
    );

    expect( $stringField->name )
        ->toBe( 'name' )
        ->and( $stringField->type )
        ->toBe( TypeEnum::String )
        ->and( $stringField->required )
        ->toBeTrue()
    ;

    // Integer type field config
    $intField = new FieldConfigDto(
        name: 'age',
        type: TypeEnum::Int,
        required: false
    );

    expect( $intField->name )
        ->toBe( 'age' )
        ->and( $intField->type )
        ->toBe( TypeEnum::Int )
        ->and( $intField->required )
        ->toBeFalse()
    ;

    // Float type field config
    $floatField = new FieldConfigDto(
        name: 'price',
        type: TypeEnum::Float,
        required: true
    );

    expect( $floatField->name )
        ->toBe( 'price' )
        ->and( $floatField->type )
        ->toBe( TypeEnum::Float )
        ->and( $floatField->required )
        ->toBeTrue()
    ;

    // Boolean type field config
    $boolField = new FieldConfigDto(
        name: 'active',
        type: TypeEnum::Bool,
        required: false
    );

    expect( $boolField->name )
        ->toBe( 'active' )
        ->and( $boolField->type )
        ->toBe( TypeEnum::Bool )
        ->and( $boolField->required )
        ->toBeFalse()
    ;

    // Array type field config
    $arrayField = new FieldConfigDto(
        name: 'tags',
        type: TypeEnum::Array,
        required: false
    );

    expect( $arrayField->name )
        ->toBe( 'tags' )
        ->and( $arrayField->type )
        ->toBe( TypeEnum::Array )
        ->and( $arrayField->required )
        ->toBeFalse()
    ;
} );
