<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Validation\TypeEnum;

test( 'whereGreaterThanOrEqual method filters data correctly', function(): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'age', type: TypeEnum::Int ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 25],
            ['id' => 2, 'name' => 'Jane', 'age' => 30],
            ['id' => 3, 'name' => 'Bob', 'age' => 17],
            ['id' => 4, 'name' => 'Alice', 'age' => 40],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by age >= 25
    $result = $collection->whereGreaterThanOrEqual( 'age', 25 )->getPage( 1 );

    expect( $result->data )
        ->toHaveCount( 3 )
        ->and( $result->data[0]->name )
        ->toBe( 'John' )
        ->and( $result->data[1]->name )
        ->toBe( 'Jane' )
        ->and( $result->data[2]->name )
        ->toBe( 'Alice' )
        ->and( $result->totalItems )
        ->toBe( 3 )
    ;
    // age 25
    // age 30
    // age 40

    foreach ( $result->data as $item ) {
        expect( $item->age )->toBeGreaterThanOrEqual( 25 );
    }
} );

test( 'whereGreaterThanOrEqual method with exact match', function(): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'age', type: TypeEnum::Int ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 25],
            ['id' => 2, 'name' => 'Jane', 'age' => 30],
            ['id' => 3, 'name' => 'Bob', 'age' => 17],
            ['id' => 4, 'name' => 'Alice', 'age' => 40],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by age >= 30 (exact match should be included)
    $result = $collection->whereGreaterThanOrEqual( 'age', 30 )->getPage( 1 );

    expect( $result->data )
        ->toHaveCount( 2 )
        ->and( $result->data[0]->name )
        ->toBe( 'Jane' )
        ->and( $result->data[1]->name )
        ->toBe( 'Alice' )
        ->and( $result->totalItems )
        ->toBe( 2 )
    ;
    // age 30
    // age 40

    foreach ( $result->data as $item ) {
        expect( $item->age )->toBeGreaterThanOrEqual( 30 );
    }
} );

test( 'whereGreaterThanOrEqual method with no matches', function(): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'age', type: TypeEnum::Int ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 25],
            ['id' => 2, 'name' => 'Jane', 'age' => 30],
            ['id' => 3, 'name' => 'Bob', 'age' => 17],
            ['id' => 4, 'name' => 'Alice', 'age' => 40],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by age >= 50 (no matches)
    $result = $collection->whereGreaterThanOrEqual( 'age', 50 )->getPage( 1 );

    expect( $result->data )
        ->toHaveCount( 0 )
        ->and( $result->totalItems )
        ->toBe( 0 )
    ;
} );
