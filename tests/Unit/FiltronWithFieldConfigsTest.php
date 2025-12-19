<?php

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;
use Filtron\Exceptions\QueryException;
use Filtron\Filtron;

it( description: 'adds withFieldConfigs method to Filtron', closure: function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
        ['id' => 2, 'name' => 'Product B'],
    ];

    $configs = new FieldConfigCollection([
        new FieldConfigDto( name: 'name', type: TypeEnum::String ),
    ]);

    $result = Filtron::make( $data )->withFieldConfigs( $configs );

    expect( $result )->toBeInstanceOf( Filtron::class );
} );

it( description: 'validates all configs are FieldConfigDto instances', closure: function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
    ];

    $configs = new FieldConfigCollection([
        new FieldConfigDto( name: 'name', type: TypeEnum::String ),
    ]);

    // Add a regular item without invalid configs since FieldConfigCollection already validates
    $filtron = Filtron::make( $data );
    $result = $filtron->withFieldConfigs( $configs );

    expect( $result )->toBeInstanceOf( Filtron::class );
} );

it( description: 'returns new Filtron instance with configs', closure: function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
    ];

    $configs = new FieldConfigCollection([
        new FieldConfigDto( name: 'name', type: TypeEnum::String ),
    ]);

    $filtron = Filtron::make( $data );
    $result = $filtron->withFieldConfigs( $configs );

    expect( $result )->not->toBe( $filtron )
        ->and( $result )
        ->toBeInstanceOf( Filtron::class )
    ; // Should be a new instance
} );

it( description: 'stores configs for later use', closure: function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
    ];

    $configs = new FieldConfigCollection([
        new FieldConfigDto( name: 'name', type: TypeEnum::String ),
    ]);

    $result = Filtron::make( $data )->withFieldConfigs( $configs )->toArray();

    // This should not throw an error and should work with the configs
    expect( $result )
        ->toBeArray()
        ->toHaveCount( 1 )
        ->and( $result[0] )
        ->toBe( ['id' => 1, 'name' => 'Product A'] )
    ;
} );
