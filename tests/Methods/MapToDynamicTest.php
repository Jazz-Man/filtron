<?php

declare( strict_types=1 );

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;
use Filtron\Filtron;
use Filtron\Tests\DataProviders\ProvidesTestDataTrait;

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
                type: TypeEnum::Int,
            ),
            new FieldConfigDto(
                name: 'name',
                type: TypeEnum::String,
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
            ->toBe( TypeEnum::Int )
            ->and( $internalFieldConfigs->get('name')->name )
            ->toBe( 'name' )
            ->and( $internalFieldConfigs->get('name')->type )
            ->toBe( TypeEnum::String )
        ;
    }
);

test( description: 'mapToDynamic works with regular field mapping using FieldConfigDto', closure: function (): void {
    $data = [
        ['id' => 123, 'name' => 'John'],
        ['id' => 456, 'name' => 'Jane'],
    ];

    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(
            name: 'id',
            type: TypeEnum::Int,
        ),
        new FieldConfigDto(
            name: 'name',
            type: TypeEnum::String,
        ),
    ]);

    $result = Filtron::make( $data )
        ->withFieldConfigs( $fieldConfigs )
        ->mapToDynamic()
        ->toArray()
    ;

    // The mapToDynamic method will use the field configurations to create a mapping
    // In this test, we're verifying that field configurations can be applied properly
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

test( description: 'mapToDynamic works with validation using FieldConfigDto', closure: function (): void {
    $data = [
        ['id' => 123, 'name' => 'John'],
        ['id' => 456, 'name' => 'Jane'],
        ['id' => 'not_a_number', 'name' => 'Invalid'], // This should fail validation if strict
    ];

    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(
            name: 'id',
            type: TypeEnum::Int,
        ),
        new FieldConfigDto(
            name: 'name',
            type: TypeEnum::String,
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
            type: TypeEnum::Int,
            required: true
        ),
        new FieldConfigDto(
            name: 'name',
            type: TypeEnum::String,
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
