<?php

use Filtron\Enums\Type;
use Filtron\Exceptions\QueryException;
use Filtron\FieldConfig;
use Filtron\Filtron;

it( description: 'adds withFieldConfigs method to Filtron', closure: static function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
        ['id' => 2, 'name' => 'Product B'],
    ];

    $configs = [
        'name' => new FieldConfig( name: 'name', field: 'name', type: Type::String ),
    ];

    $result = Filtron::make( $data )->withFieldConfigs( $configs );

    expect( $result )->toBeInstanceOf( Filtron::class );
} );

it( description: 'validates all configs are FieldConfig instances', closure: static function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
    ];

    $configs = [
        'name' => new FieldConfig( name: 'name', field: 'name', type: Type::String ),
        'invalid' => 'not_a_field_config', // This should cause an error
    ];

    expect( static fn () => Filtron::make( $data )->withFieldConfigs( $configs ) )
        ->toThrow( exception: QueryException::class, exceptionMessage: 'must be FieldConfig instances' )
    ;
} );

it( description: 'returns new Filtron instance with configs', closure: static function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
    ];

    $configs = [
        'name' => new FieldConfig( name: 'name', field: 'name', type: Type::String ),
    ];

    $filtron = Filtron::make( $data );
    $result = $filtron->withFieldConfigs( $configs );

    expect( $result )->not->toBe( $filtron )
        ->and( $result )
        ->toBeInstanceOf( Filtron::class )
    ; // Should be a new instance
} );

it( description: 'stores configs for later use', closure: static function (): void {
    $data = [
        ['id' => 1, 'name' => 'Product A'],
    ];

    $configs = [
        'name' => new FieldConfig( name: 'name', field: 'name', type: Type::String ),
    ];

    $result = Filtron::make( $data )->withFieldConfigs( $configs )->toArray();

    // This should not throw an error and should work with the configs
    expect( $result )
        ->toBeArray()
        ->toHaveCount( 1 )
        ->and( $result[0] )
        ->toBe( ['id' => 1, 'name' => 'Product A'] )
    ;
} );
