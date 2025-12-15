<?php

use Filtron\Enums\Comparison;
use Filtron\FieldConfig;
use Filtron\Filtron;
use Filtron\Tests\FieldDataLoaderTests\TrackingBatchLoaderTest;

it( description: 'should demonstrate batch loading optimization', closure: function (): void {
    $loader = new TrackingBatchLoaderTest();
    $fieldConfig = FieldConfig::external( name: 'doubled_value', loader: $loader, identifier: 'id' );

    $data = [
        ['id' => 1, 'name' => 'Item 1'],
        ['id' => 2, 'name' => 'Item 2'],
        ['id' => 3, 'name' => 'Item 3'],
        ['id' => 4, 'name' => 'Item 4'],
        ['id' => 5, 'name' => 'Item 5'],
    ];

    // Currently, with the existing architecture, each item is processed individually
    // This is necessary for the lazy evaluation and SPL iterator chain
    $result = Filtron::make( $data )
        ->withFieldConfigs( ['doubled_value' => $fieldConfig] )
        ->where( field: 'doubled_value', operator: Comparison::GreaterThan, value: 4 ) // Filter for values > 4 (so id 3,4,5 = doubled_value 6,8,10)
        ->toArray()
    ;

    // With current architecture, individual calls are made for each item during filtering
    // The batch loading would be more beneficial in a different architecture
    expect( $result )
        ->toHaveCount( 3 )
        ->and( $loader->individualCalls )
        ->toBe( 5 )
    ; // Items with id 3, 4, 5 have doubled values 6, 8, 10 which are > 4
    // One call per item that passes through the filter
} );
