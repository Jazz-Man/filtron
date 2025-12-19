<?php

use Filtron\Attributes\MapField;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\ComparisonEnum;
use Filtron\Enums\TypeEnum;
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
        'productId' => new FieldConfigDto(
            name: 'productId',
            type: TypeEnum::Int,
            required: true
        ),
        'productName' => new FieldConfigDto(
            name: 'productName',
            type: TypeEnum::String,
            required: true
        ),
        'productPrice' => new FieldConfigDto(
            name: 'productPrice',
            type: TypeEnum::Float,
            required: true
        ),
    ];

    // Create FieldConfigCollection with all required field configurations
    $fieldConfigs = new \Filtron\Collections\FieldConfigCollection([
        new FieldConfigDto(name: 'id', type: TypeEnum::Int, required: true),
        new FieldConfigDto(name: 'name', type: TypeEnum::String, required: true),
        new FieldConfigDto(name: 'price', type: TypeEnum::Float, required: true)
    ]);

    $result = Filtron::make( $data )
        ->withFieldConfigs( $fieldConfigs )
        ->select('id', 'name', 'price')
        ->toArray()
    ;

    dump( $result );

} catch ( Exception $e ) {
    dump( $e );
}
