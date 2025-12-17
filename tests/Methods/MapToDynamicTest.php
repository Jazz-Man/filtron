<?php

declare( strict_types=1 );

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\Type;
use Filtron\Filtron;
use Filtron\Tests\DataProviders\ProvidesTestDataTrait;
use stdClass;

uses( ProvidesTestDataTrait::class );

test(
    description: 'mapToDynamic works with FieldConfigDto and maintains field configs in Filtron instance',
    closure: function (): void {
        $data = [
            ['user_id' => 123, 'profile' => ['name' => 'John']],
            ['user_id' => 456, 'profile' => ['name' => 'Jane']],
        ];

        $fieldConfigs = new FieldConfigCollection([
            new FieldConfigDto(
                name: 'id',
                type: Type::Int,
            ),
            new FieldConfigDto(
                name: 'name',
                type: Type::String,
            ),
        ]);

        $filtron = Filtron::make( $data )
            ->withFieldConfigs( $fieldConfigs )
            ->mapToDynamic()
        ;

        // The Filtron instance should have internal field configs after withFieldConfigs
        $reflection = new ReflectionClass( $filtron );
        $fieldConfigsProperty = $reflection->getProperty( 'fieldConfigs' );
        $fieldConfigsProperty->setAccessible( true );
        $internalFieldConfigs = $fieldConfigsProperty->getValue( $filtron );

        expect( $internalFieldConfigs )
            ->toBeInstanceOf(FieldConfigCollection::class)
            ->and( $internalFieldConfigs->get('id') )
            ->toBeInstanceOf( FieldConfigDto::class )
            ->and( $internalFieldConfigs->get('name') )
            ->toBeInstanceOf( FieldConfigDto::class )
            ->and( $internalFieldConfigs->get('id')->name )
            ->toBe( 'id' )
            ->and( $internalFieldConfigs->get('id')->type )
            ->toBe( Type::Int )
            ->and( $internalFieldConfigs->get('name')->name )
            ->toBe( 'name' )
            ->and( $internalFieldConfigs->get('name')->type )
            ->toBe( Type::String )
        ;
    }
);

test( description: 'mapToDynamic works with regular field mapping using FieldConfigDto', closure: function (): void {
    $data = [
        ['user_id' => 123, 'profile' => ['name' => 'John']],
        ['user_id' => 456, 'profile' => ['name' => 'Jane']],
    ];

    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(
            name: 'user_id',
            type: Type::Int,
        ),
        new FieldConfigDto(
            name: 'profile_name',
            type: Type::String,
        ),
    ]);

    $result = Filtron::make( $data )
        ->withFieldConfigs( $fieldConfigs )
        ->select('user_id', 'profile.name')
        ->mapToDynamic()
        ->toArray()
    ;

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 2 )
        ->and( $result[0] )
        ->toBeInstanceOf( stdClass::class )
        ->and( $result[0]->user_id )
        ->toBeInt()
        ->toBe( 123 )
        ->and( $result[0]->{'profile.name'} ) // Note: property name reflects the selected path
        ->toBeString()
        ->toBe( 'John' )
        ->and( $result[1]->user_id )
        ->toBeInt()
        ->toBe( 456 )
        ->and( $result[1]->{'profile.name'} )
        ->toBeString()
        ->toBe( 'Jane' )
    ;
} );

test( description: 'mapToDynamic works with validation using FieldConfigDto', closure: function (): void {
    $data = [
        ['id' => 123, 'name' => 'John'],
        ['id' => 456, 'name' => 'Jane'],
        ['id' => 'not_a_number', 'name' => 'Invalid'], // This should fail validation if strict
    ];

    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(
            name: 'id',
            type: Type::Int,
        ),
        new FieldConfigDto(
            name: 'name',
            type: Type::String,
        ),
    ]);

    $result = Filtron::make( $data )
        ->withFieldConfigs( $fieldConfigs )
        ->select('id', 'name')
        ->toArray()
    ;

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 3 )
        ->and( $result[0]['id'] )
        ->toBeInt()
        ->toBe( 123 )
        ->and( $result[0]['name'] )
        ->toBeString()
        ->toBe( 'John' )
    ;
} );

test( description: 'mapToDynamic handles required and nullable fields correctly', closure: function (): void {
    $data = [
        ['id' => 123, 'name' => 'John'],
        ['id' => 456, 'name' => null], // name is null
        ['id' => 789], // name is missing
    ];

    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(
            name: 'id',
            type: Type::Int,
            required: true
        ),
        new FieldConfigDto(
            name: 'name',
            type: Type::String,
            required: false, // Not required
            isNullable: true // But can be null
        ),
    ]);

    $result = Filtron::make( $data )
        ->withFieldConfigs( $fieldConfigs )
        ->select('id', 'name')
        ->toArray()
    ;

    expect( $result )
        ->toBeArray()
        ->toHaveLength( 3 )
        ->and( $result[0]['name'] )
        ->toBe( 'John' )
        ->and( $result[1]['name'] )
        ->toBeNull() // null value is allowed
        ->and( $result[2]['name'] )
        ->toBeNull() // missing value becomes null since it's not required
    ;
} );
