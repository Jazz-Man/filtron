<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Validation\TypeEnum;

test( 'whereContains method filters data correctly', function(): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'email', type: TypeEnum::String ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John Smith', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane Doe', 'email' => 'jane@example.com'],
            ['id' => 3, 'name' => 'Bob Johnson', 'email' => 'bob@test.com'],
            ['id' => 4, 'name' => 'Alice Brown', 'email' => 'alice@example.com'],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by name containing 'John'
    // This should match both 'John Smith' and 'Bob Johnson' (since 'John' is in 'Johnson')
    $result = $collection->whereContains( 'name', 'John' )->getPage( 1 );

    expect( $result->data )
        ->toHaveCount( 2 )
        ->and( $result->data[0]->name )
        ->toBe( 'John Smith' )
        ->and( $result->data[1]->name )
        ->toBe( 'Bob Johnson' )
        ->and( $result->totalItems )
        ->toBe( 2 )
    ;
} );

test( 'whereContains method with multiple matches', function(): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'email', type: TypeEnum::String ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John Smith', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane Doe', 'email' => 'jane@example.com'],
            ['id' => 3, 'name' => 'Bob Johnson', 'email' => 'bob@test.com'],
            ['id' => 4, 'name' => 'Alice Brown', 'email' => 'alice@example.com'],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by email containing 'example.com'
    $result = $collection->whereContains( 'email', 'example.com' )->getPage( 1 );

    expect( $result->data )
        ->toHaveCount( 3 )
        ->and( $result->data[0]->name )
        ->toBe( 'John Smith' )
        ->and( $result->data[1]->name )
        ->toBe( 'Jane Doe' )
        ->and( $result->data[2]->name )
        ->toBe( 'Alice Brown' )
        ->and( $result->totalItems )
        ->toBe( 3 )
    ;
} );

test( 'whereContains method with no matches', function(): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'email', type: TypeEnum::String ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John Smith', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane Doe', 'email' => 'jane@example.com'],
            ['id' => 3, 'name' => 'Bob Johnson', 'email' => 'bob@test.com'],
            ['id' => 4, 'name' => 'Alice Brown', 'email' => 'alice@example.com'],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Test filtering by name containing 'Zoe'
    $result = $collection->whereContains( 'name', 'Zoe' )->getPage( 1 );

    expect( $result->data )
        ->toHaveCount( 0 )
        ->and( $result->totalItems )
        ->toBe( 0 )
    ;
} );
