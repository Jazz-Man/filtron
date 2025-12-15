<?php

use Filtron\Enums\Type;
use Filtron\FieldConfig;

it( description: 'creates a FieldConfig instance with readonly properties', closure: function (): void {
    $config = new FieldConfig(
        name: 'test_field',
        field: 'data.test',
        type: Type::String,
        required: true,
        defaultValue: 'default',
        loader: null,
        identifier: null
    );

    expect( $config )
        ->toBeInstanceOf( FieldConfig::class )
        ->and( $config->name )
        ->toBe( 'test_field' )
        ->and( $config->field )
        ->toBe( 'data.test' )
        ->and( $config->type )
        ->toBe( Type::String )
        ->and( $config->required )
        ->toBeTrue()
        ->and( $config->defaultValue )
        ->toBe( 'default' )
        ->and( $config->loader )
        ->toBeNull()
        ->and( $config->identifier )
        ->toBeNull()
    ;
} );
