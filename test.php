<?php

use Filtron\Attributes\MapField;
use Filtron\Enums\Comparison;
use Filtron\Enums\Type;
use Filtron\FieldConfig;
use Filtron\Filtron;

require_once __DIR__.'/vendor/autoload.php';

class test {

    #[MapField( 'productId', required: true )]
    public int $id;

    #[MapField( 'productName', required: true )]
    public string $name;
    
    
    #[MapField( 'price', required: true )]
    public string $price;
}

try {

    $data = [
        ['id' => 1, 'name' => 'Product A  ', 'price' => '10.99'],  // name has trailing spaces
        ['id' => 2, 'name' => " Product B \n", 'price' => '20.50'],   // name has leading space
    ];

    $arrayConfig = [
        'productId' => new FieldConfig(
            name: 'productId',
            field: 'id',
            type: Type::Int,
        ),
        'productName' => new FieldConfig(
            name: 'productName',
            field: 'name',
            type: Type::String,
            trim: true,  // Enable trim functionality
        ),
        'productPrice' => new FieldConfig(
            name: 'productPrice',
            field: 'price',
            type: Type::Float,
        ),
    ];

    $result = Filtron::make( $data )
        ->withFieldConfigsNew( $arrayConfig )
        ->where('productPrice' ,Comparison::Equals, 10.99)
//        ->mapToClass( test::class )
        ->toArray()
    ;

    dump( $result );

} catch ( Exception $e ) {
    dump( $e );
}
