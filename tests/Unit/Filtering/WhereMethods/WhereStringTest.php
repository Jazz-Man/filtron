<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Validation\TypeEnum;

test( 'whereStartsWith method filters data correctly', function (): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'email', type: TypeEnum::String ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane', 'email' => 'jane@gmail.com'],
            ['id' => 3, 'name' => 'Bob', 'email' => 'bob@test.com'],
            ['id' => 4, 'name' => 'Alice', 'email' => 'alice@yahoo.com'],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    // Test filtering by name starting with 'J'
    $result = $collection->whereStartsWith( 'name', 'J' )->getPage();

    expect( $result->data )->toHaveCount( 2 );
    $names = [$result->data[0]->name, $result->data[1]->name];
    expect( $names )
        ->toContain( 'John' )
        ->and( $names )
        ->toContain( 'Jane' )
        ->and( $result->totalItems )
        ->toBe( 2 )
    ;
} );

test( 'whereEndsWith method filters data correctly', function (): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'email', type: TypeEnum::String ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane', 'email' => 'jane@gmail.com'],
            ['id' => 3, 'name' => 'Bob', 'email' => 'bob@test.com'],
            ['id' => 4, 'name' => 'Alice', 'email' => 'alice@yahoo.com'],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    // Test filtering by email ending with 'com'
    $result = $collection->whereEndsWith( 'email', 'com' )->getPage();

    expect( $result->data )->toHaveCount( 4 );
    $names = [$result->data[0]->name, $result->data[1]->name, $result->data[2]->name, $result->data[3]->name];
    expect( $names )
        ->toContain( 'John' )
        ->and( $names )
        ->toContain( 'Jane' )
        ->and( $names )
        ->toContain( 'Bob' )
        ->and( $names )
        ->toContain( 'Alice' )
        ->and( $result->totalItems )
        ->toBe( 4 )
    ;
} );
