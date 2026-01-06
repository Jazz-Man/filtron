<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Validation\TypeEnum;

test( 'whereBetween method filters data correctly', function (): void {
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
            ['id' => 5, 'name' => 'Charlie', 'age' => 35],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    // Test filtering by age between 20 and 35 (inclusive)
    $result = $collection->whereBetween( 'age', 20, 35 )->getPage();

    expect( $result->data )->toHaveCount( 3 );
    $names = [$result->data[0]->name, $result->data[1]->name, $result->data[2]->name];
    expect( $names )
        ->toContain( 'John' )
        ->and( $names )
        ->toContain( 'Jane' )
        ->and( $names )
        ->toContain( 'Charlie' )
        ->and( $result->totalItems )
        ->toBe( 3 )
    ;     // age 25
    // age 30
    // age 35
} );

test( 'whereIn method filters data correctly', function (): void {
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
            ['id' => 5, 'name' => 'Charlie', 'age' => 35],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    // Test filtering by age in [25, 30, 17]
    $result = $collection->whereIn( 'age', [25, 30, 17] )->getPage();

    expect( $result->data )->toHaveCount( 3 );
    $names = [$result->data[0]->name, $result->data[1]->name, $result->data[2]->name];
    expect( $names )
        ->toContain( 'John' )
        ->and( $names )
        ->toContain( 'Jane' )
        ->and( $names )
        ->toContain( 'Bob' )
        ->and( $result->totalItems )
        ->toBe( 3 )
    ;     // age 25
    // age 30
    // age 17
} );

test( 'whereNotIn method filters data correctly', function (): void {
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
            ['id' => 5, 'name' => 'Charlie', 'age' => 35],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    // Test filtering by age not in [25, 17]
    $result = $collection->whereNotIn( 'age', [25, 17] )->getPage();

    expect( $result->data )->toHaveCount( 3 );
    $names = [$result->data[0]->name, $result->data[1]->name, $result->data[2]->name];
    expect( $names )
        ->toContain( 'Jane' )
        ->and( $names )
        ->toContain( 'Alice' )
        ->and( $names )
        ->toContain( 'Charlie' )
        ->and( $result->totalItems )
        ->toBe( 3 )
    ;     // age 30
    // age 40
    // age 35
} );
