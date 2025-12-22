<?php

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;
use Filtron\Support\DataLoader;
use Filtron\Support\TypeValidator;

require_once __DIR__.'/../vendor/autoload.php';

// Sample data
$data = [
    ['id' => 1, 'name' => 'John Doe', 'age' => 35, 'email' => 'john@example.com'],
    ['id' => 2, 'name' => 'Jane Smith', 'age' => 28, 'email' => 'jane@example.com'],
    ['id' => 3, 'name' => 'Bob Johnson', 'age' => 42, 'email' => 'bob@example.com'],
    ['id' => 4, 'name' => 'Alice Brown', 'age' => null, 'email' => 'alice@example.com'], // nullable age
    ['id' => 5, 'name' => '', 'age' => 30, 'email' => 'invalid-email'], // invalid name and email
];

// Define field configurations
$fieldConfigs = new FieldConfigCollection( [
    new FieldConfigDto(
        name: 'id',
        type: TypeEnum::Int,
        required: true,
        validator: static fn ( $value ) => TypeValidator::isInt( $value ) ? true : 'ID must be an integer'
    ),
    new FieldConfigDto(
        name: 'name',
        type: TypeEnum::String,
        required: true,
        validator: static fn ( $value ) => TypeValidator::isString( $value ) && ! empty( trim( $value ) ) ? true : 'Name must be a string and cannot be empty'
    ),
    new FieldConfigDto(
        name: 'age',
        type: TypeEnum::Int,
        required: false,
        isNullable: true, // age can be null
        validator: static fn ( $value ) => null === $value || ( TypeValidator::isInt( $value ) && 0 <= $value ) ? true : 'Age must be an integer and non-negative'
    ),
    new FieldConfigDto(
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validator: static fn ( $value ) => TypeValidator::isEmail( $value ) ? true : 'Must be a valid email address'
    ),
] );

$loader = new DataLoader();

// Add field configurations with callables that extract data from objects
$loader->addField( $fieldConfigs->get( 'id' ), static fn ( $object, FieldConfigDto $fieldConfig ) => $object['id'] ?? null )
    ->addField( $fieldConfigs->get( 'name' ), static fn ( $object, FieldConfigDto $fieldConfig ) => $object['name'] ?? null )
    ->addField( $fieldConfigs->get( 'email' ), static fn ( $object, FieldConfigDto $fieldConfig ) => $object['email'] ?? null )
    ->addField( $fieldConfigs->get( 'age' ), static fn ( $object, FieldConfigDto $fieldConfig ) => $object['age'] ?? null )
;

// Add all data objects to process
foreach ( $data as $obj ) {
    $loader->addData( $obj );
}


dump($loader);