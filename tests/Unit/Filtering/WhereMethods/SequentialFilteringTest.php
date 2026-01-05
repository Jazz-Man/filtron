<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Filtering\ComparisonEnum;
use Filtron\Validation\TypeEnum;

test( 'sequential filtering with whereContains and whereGreaterThanOrEqual', function(): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'age', type: TypeEnum::Int ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John Smith', 'age' => 25],
            ['id' => 2, 'name' => 'Jane Doe', 'age' => 30],
            ['id' => 3, 'name' => 'Bob Johnson', 'age' => 45],
            ['id' => 4, 'name' => 'Alice John', 'age' => 35],
            ['id' => 5, 'name' => 'Charlie Brown', 'age' => 20],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Apply sequential filters like in the example: whereContains('name', 'John') then whereGreaterThanOrEqual('age', 40)
    $result = $collection->whereContains( 'name', 'John' )
        ->whereGreaterThanOrEqual( 'age', 40 )
        ->getPage( 1 )
    ;

    // Should match 'John Smith' (age 25 - not >= 40) and 'Bob Johnson' (age 45 - matches both) and 'Alice John' (age 35 - not >= 40)
    // So only 'Bob Johnson' should match both conditions
    expect( $result->data )
        ->toHaveCount( 1 )
        ->and( $result->data[0]->name )
        ->toBe( 'Bob Johnson' )
        ->and( $result->data[0]->age )
        ->toBe( 45 )
        ->and( $result->totalItems )
        ->toBe( 1 )
    ;
} );

test( 'sequential filtering with multiple conditions', function(): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'age', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'score', type: TypeEnum::Int ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 25, 'score' => 80],
            ['id' => 2, 'name' => 'Jane', 'age' => 30, 'score' => 90],
            ['id' => 3, 'name' => 'Bob', 'age' => 45, 'score' => 70],
            ['id' => 4, 'name' => 'Alice', 'age' => 35, 'score' => 95],
            ['id' => 5, 'name' => 'Charlie', 'age' => 20, 'score' => 85],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 10
    );

    // Apply multiple sequential filters
    $result = $collection->where( 'age', ComparisonEnum::GreaterThan, 20 )
        ->where( 'score', ComparisonEnum::GreaterThanOrEqual, 80 )
        ->whereContains( 'name', 'e' )  // Names containing 'e' (case-sensitive)
        ->getPage( 1 )
    ;

    // Should match records where age > 20 AND score >= 80 AND name contains 'e'
    // Jane (age 30>20, score 90>=80, name contains 'e') and Alice (age 35>20, score 95>=80, name contains 'e')
    expect( $result->data )->toHaveCount( 2 );
    $names = [$result->data[0]->name, $result->data[1]->name];
    expect( $names )
        ->toContain( 'Jane' )
        ->and( $names )
        ->toContain( 'Alice' )
        ->and( $result->totalItems )
        ->toBe( 2 )
    ;
} );

test( 'sequential filtering preserves data integrity', function(): void {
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

    // Apply sequential filters
    $result = $collection->where( 'age', ComparisonEnum::GreaterThan, 15 )
        ->whereContains( 'name', 'e' )  // Names containing 'e'
        ->getPage( 1 )
    ;

    // Should match Jane (age 30>15 and name contains 'e') and Alice (age 40>15 and name contains 'e')
    expect( $result->data )->toHaveCount( 2 );
    $names = [$result->data[0]->name, $result->data[1]->name];
    expect( $names )
        ->toContain( 'Jane' )
        ->and( $names )
        ->toContain( 'Alice' )
        ->and( $result->totalItems )
        ->toBe( 2 )
    ;

    // Verify that all properties are preserved
    foreach ( $result->data as $item ) {
        expect( $item )
            ->toHaveProperty( 'id' )
            ->and( $item )
            ->toHaveProperty( 'name' )
            ->and( $item )
            ->toHaveProperty( 'age' )
        ;
    }
} );
