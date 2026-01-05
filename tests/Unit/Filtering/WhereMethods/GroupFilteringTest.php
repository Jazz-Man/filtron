<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Filtering\ComparisonEnum;
use Filtron\Validation\TypeEnum;

test( 'andGroup filters data correctly', function (): void {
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
        fieldCollection: $fieldConfigs
    );

    // Test AND group: age > 20 AND name contains 'a' (case-sensitive)
    $result = $collection->andGroup( function ( $group ): void {
        $group->where( 'age', ComparisonEnum::GreaterThan, 20 );
        $group->whereContains( 'name', 'a' );
    } )->getPage();

    // Should match Jane (age 30 > 20 AND name 'Jane' contains 'a') and Alice (age 40 > 20 AND name 'Alice' contains 'A' not 'a')
    // Actually only Jane matches both conditions (case-sensitive)
    expect( $result->data )
        ->toHaveCount( 1 )
        ->and( $result->data[0]->name )
        ->toBe( 'Jane' )
        ->and( $result->totalItems )
        ->toBe( 1 )
    ;
} );

test( 'orGroup filters data correctly', function (): void {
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
        fieldCollection: $fieldConfigs
    );

    // Test OR group: age < 20 OR name contains 'o' (case-sensitive)
    $result = $collection->orGroup( function ( $group ): void {
        $group->where( 'age', ComparisonEnum::LesserThan, 20 );
        $group->whereContains( 'name', 'o' );
    } )->getPage();

    // Should match Bob (age 17 < 20) and John (name 'John' contains 'o')
    expect( $result->data )->toHaveCount( 2 );
    $names = [$result->data[0]->name, $result->data[1]->name];
    expect( $names )
        ->toContain( 'Bob' )
        ->and( $names )
        ->toContain( 'John' )
        ->and( $result->totalItems )
        ->toBe( 2 )
    ;
} );

test( 'xorGroup filters data correctly', function (): void {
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
        fieldCollection: $fieldConfigs
    );

    // Test XOR group: age > 30 XOR name contains 'o' (case-sensitive)
    $result = $collection->xorGroup( function ( $group ): void {
        $group->where( 'age', ComparisonEnum::GreaterThan, 30 );
        $group->whereContains( 'name', 'o' );
    } )->getPage();

    // Should match John (name 'John' contains 'o' but age 25 not > 30)
    // Bob (name 'Bob' contains 'o' but age 17 not > 30)
    // Alice (age 40 > 30 but name 'Alice' doesn't contain 'o')
    // XOR is true when exactly one condition is true
    expect( $result->data )->toHaveCount( 3 );
    $names = [$result->data[0]->name, $result->data[1]->name, $result->data[2]->name];
    expect( $names )
        ->toContain( 'John' )
        ->and( $names )
        ->toContain( 'Bob' )
        ->and( $names )
        ->toContain( 'Alice' )
        ->and( $result->totalItems )
        ->toBe( 3 )
    ;
} );
