<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Filtering\ComparisonEnum;
use Filtron\Validation\TypeEnum;

test( 'where method filters data correctly', function(): void {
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
            ['id' => 4, 'name' => 'Alice', 'age' => 25],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by age = 25
    $result = $collection->where( 'age', ComparisonEnum::Equals, 25 )->getPage( 1 );

    expect( $result->data )
        ->toHaveCount( 2 )
        ->and( $result->data[0]->name )
        ->toBe( 'John' )
        ->and( $result->data[1]->name )
        ->toBe( 'Alice' )
        ->and( $result->totalItems )
        ->toBe( 2 )
    ;
} );

test( 'where method with string comparison', function(): void {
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
            ['id' => 4, 'name' => 'Alice', 'age' => 25],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by name = 'Jane'
    $result = $collection->where( 'name', ComparisonEnum::Equals, 'Jane' )->getPage( 1 );

    expect( $result->data )
        ->toHaveCount( 1 )
        ->and( $result->data[0]->name )
        ->toBe( 'Jane' )
        ->and( $result->data[0]->age )
        ->toBe( 30 )
        ->and( $result->totalItems )
        ->toBe( 1 )
    ;
} );

test( 'where method with greater than comparison', function(): void {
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
            ['id' => 4, 'name' => 'Alice', 'age' => 25],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by age > 20
    $result = $collection->where( 'age', ComparisonEnum::GreaterThan, 20 )->getPage( 1 );

    expect( $result->data )
        ->toHaveCount( 3 )
        ->and( $result->totalItems )
        ->toBe( 3 )
    ;

    foreach ( $result->data as $item ) {
        expect( $item->age )->toBeGreaterThan( 20 );
    }
} );
