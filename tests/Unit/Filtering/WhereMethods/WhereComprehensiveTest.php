<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Filtering\ComparisonEnum;
use Filtron\Validation\TypeEnum;

test( 'all where methods work correctly in combination', function (): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'age', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'score', type: TypeEnum::Float ) )
        ->add( new FieldConfigDto( name: 'status', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'email', type: TypeEnum::String ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 25, 'score' => 85.5, 'status' => 'active', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane', 'age' => 30, 'score' => 92.0, 'status' => 'inactive', 'email' => 'jane@gmail.com'],
            ['id' => 3, 'name' => 'Bob', 'age' => 17, 'score' => 78.3, 'status' => 'active', 'email' => 'bob@test.com'],
            ['id' => 4, 'name' => 'Alice', 'age' => 40, 'score' => 95.7, 'status' => 'pending', 'email' => 'alice@yahoo.com'],
            ['id' => 5, 'name' => 'Charlie', 'age' => 35, 'score' => 88.9, 'status' => 'active', 'email' => 'charlie@company.com'],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    // Test multiple where methods in sequence
    $result = $collection
        ->whereGreaterThanOrEqual( 'age', 25 )
        ->whereLesserThan( 'age', 40 )
        ->whereContains( 'email', 'example.com' )  // Only John
        ->getPage()
    ;

    expect( $result->data )
        ->toHaveCount( 1 )
        ->and( $result->data[0]->name )
        ->toBe( 'John' )
        ->and( $result->totalItems )
        ->toBe( 1 )
    ;
} );

test( 'all where methods work with various data types', function (): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'age', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'score', type: TypeEnum::Float ) )
        ->add( new FieldConfigDto( name: 'status', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'email', type: TypeEnum::String ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 25, 'score' => 85.5, 'status' => 'active', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane', 'age' => 30, 'score' => 92.0, 'status' => 'inactive', 'email' => 'jane@gmail.com'],
            ['id' => 3, 'name' => 'Bob', 'age' => 17, 'score' => 78.3, 'status' => 'active', 'email' => 'bob@test.com'],
            ['id' => 4, 'name' => 'Alice', 'age' => 40, 'score' => 95.7, 'status' => 'pending', 'email' => 'alice@yahoo.com'],
            ['id' => 5, 'name' => 'Charlie', 'age' => 35, 'score' => 88.9, 'status' => 'active', 'email' => 'charlie@company.com'],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    // Test various where methods with different data types
    $result = $collection
        ->where( 'status', ComparisonEnum::Equals, 'active' )  // String comparison
        ->whereGreaterThan( 'age', 20 )  // Numeric comparison
        ->whereGreaterThanOrEqual( 'score', 85.0 )  // Float comparison
        ->whereNotEquals( 'name', 'Bob' )  // String not equals
        ->getPage()
    ;

    // Should match John (active, age 25 > 20, score 85.5 >= 85.0, name not 'Bob')
    // and Charlie (active, age 35 > 20, score 88.9 >= 85.0, name not 'Bob')
    expect( $result->data )->toHaveCount( 2 );
    $names = [$result->data[0]->name, $result->data[1]->name];
    expect( $names )
        ->toContain( 'John' )
        ->and( $names )
        ->toContain( 'Charlie' )
        ->and( $result->totalItems )
        ->toBe( 2 )
    ;
} );

test( 'complex filtering with multiple conditions', function (): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'age', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'score', type: TypeEnum::Float ) )
        ->add( new FieldConfigDto( name: 'status', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'email', type: TypeEnum::String ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 25, 'score' => 85.5, 'status' => 'active', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane', 'age' => 30, 'score' => 92.0, 'status' => 'inactive', 'email' => 'jane@gmail.com'],
            ['id' => 3, 'name' => 'Bob', 'age' => 17, 'score' => 78.3, 'status' => 'active', 'email' => 'bob@test.com'],
            ['id' => 4, 'name' => 'Alice', 'age' => 40, 'score' => 95.7, 'status' => 'pending', 'email' => 'alice@yahoo.com'],
            ['id' => 5, 'name' => 'Charlie', 'age' => 35, 'score' => 88.9, 'status' => 'active', 'email' => 'charlie@company.com'],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    // Test complex filtering with multiple conditions
    $result = $collection
        ->whereIn( 'age', [25, 30, 35] )  // Ages 25, 30, or 35
        ->whereIsNumeric( 'score' )  // Score is numeric
        ->whereStartsWith( 'name', 'J' )  // Name starts with 'J' or age is in the list
        ->getPage()
    ;

    // Should match John (age 25 in list, score numeric, name starts with 'J')
    // and Jane (age 30 in list, score numeric, name starts with 'J')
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
