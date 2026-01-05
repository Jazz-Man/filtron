<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Filtering\ComparisonEnum;
use Filtron\Validation\TypeEnum;

test( 'sequential group filtering works correctly', function (): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'age', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'status', type: TypeEnum::String ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 25, 'status' => 'active'],
            ['id' => 2, 'name' => 'Jane', 'age' => 30, 'status' => 'inactive'],
            ['id' => 3, 'name' => 'Bob', 'age' => 17, 'status' => 'active'],
            ['id' => 4, 'name' => 'Alice', 'age' => 40, 'status' => 'pending'],
            ['id' => 5, 'name' => 'Charlie', 'age' => 35, 'status' => 'active'],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    // Test sequential groups: apply OR group first, then filter by status
    $result = $collection->orGroup( function ( $group ): void {
        $group->where( 'age', ComparisonEnum::LesserThan, 18 );
        $group->where( 'age', ComparisonEnum::GreaterThan, 30 );
    } )->where( 'status', ComparisonEnum::Equals, 'active' )
        ->getPage()
    ;

    // Should match Bob (age 17 < 18 AND status 'active') and Charlie (age 35 > 30 AND status 'active')
    expect( $result->data )->toHaveCount( 2 );
    $names = [$result->data[0]->name, $result->data[1]->name];
    expect( $names )
        ->toContain( 'Bob' )
        ->and( $names )
        ->toContain( 'Charlie' )
        ->and( $result->totalItems )
        ->toBe( 2 )
    ;
} );

test( 'combining groups with regular filters', function (): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
        ->add( new FieldConfigDto( name: 'age', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'status', type: TypeEnum::String ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John', 'age' => 25, 'status' => 'active'],
            ['id' => 2, 'name' => 'Jane', 'age' => 30, 'status' => 'inactive'],
            ['id' => 3, 'name' => 'Bob', 'age' => 17, 'status' => 'active'],
            ['id' => 4, 'name' => 'Alice', 'age' => 40, 'status' => 'pending'],
            ['id' => 5, 'name' => 'Charlie', 'age' => 35, 'status' => 'active'],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    // Test combining OR group with regular filters: (age > 20 OR status = 'pending') AND name contains 'a' (case-insensitive in data)
    $result = $collection->orGroup( function ( $group ): void {
        $group->where( 'age', ComparisonEnum::GreaterThan, 20 );
        $group->where( 'status', ComparisonEnum::Equals, 'pending' );
    } )->whereGreaterThanOrEqual( 'age', 25 )
        ->getPage()
    ;

    // Should match John (age 25 > 20), Jane (age 30 > 20), Alice (status 'pending'), Charlie (age 35 > 20)
    // After additional filter whereGreaterThanOrEqual('age', 25): John, Jane, Alice, Charlie
    expect( $result->data )->toHaveCount( 4 );
    $names = [$result->data[0]->name, $result->data[1]->name, $result->data[2]->name, $result->data[3]->name];
    expect( $names )
        ->toContain( 'John' )
        ->and( $names )
        ->toContain( 'Jane' )
        ->and( $names )
        ->toContain( 'Alice' )
        ->and( $names )
        ->toContain( 'Charlie' )
        ->and( $result->totalItems )
        ->toBe( 4 )
    ;
} );
