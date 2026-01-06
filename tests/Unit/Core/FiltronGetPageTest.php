<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Validation\TypeEnum;

test( 'getPage method works with default parameter', function (): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John'],
            ['id' => 2, 'name' => 'Jane'],
            ['id' => 3, 'name' => 'Bob'],
            ['id' => 4, 'name' => 'Alice'],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs
    );

    // Test getPage without parameter (should default to page 1)
    $result1 = $collection->getPage();

    // Test getPage with explicit parameter 1
    $result2 = $collection->getPage();

    // Both results should be identical
    expect( $result1->data )
        ->toHaveCount( count( $result2->data ) )
        ->and( $result1->currentPage )
        ->toBe( $result2->currentPage )
        ->and( $result1->totalItems )
        ->toBe( $result2->totalItems )
        ->and( $result1->hasNext )
        ->toBe( $result2->hasNext )
    ;
} );

test( 'getPage method still works with explicit page parameter', function (): void {
    $fieldConfigs = new FieldConfigCollection();
    $fieldConfigs->add( new FieldConfigDto( name: 'id', type: TypeEnum::Int ) )
        ->add( new FieldConfigDto( name: 'name', type: TypeEnum::String ) )
    ;

    $loader = new DataLoader(
        source: [
            ['id' => 1, 'name' => 'John'],
            ['id' => 2, 'name' => 'Jane'],
            ['id' => 3, 'name' => 'Bob'],
            ['id' => 4, 'name' => 'Alice'],
        ],
        fieldCollection: $fieldConfigs
    );

    $collection = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 2  // Small page size to enable multiple pages
    );

    // Test getPage with explicit parameter
    $result = $collection->getPage();

    expect( $result->data )
        ->toHaveCount( 2 )
        ->and( $result->currentPage )
        ->toBe( 1 )
        ->and( $result->totalPages )
        ->toBe( 2 )
        ->and( $result->hasNext )
        ->toBeTrue()
    ;
} );
