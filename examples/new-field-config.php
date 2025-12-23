<?php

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
];

$loader = new DataLoader();

// Add field configurations with callables that extract data from objects
try {
    $loader->addField(
        new FieldConfigDto(
            name: 'id',
            extractCallback: static fn ( $object ) => $object['id'] ?? null,
            validatorCallback: static fn ( $value ) => TypeValidator::isInt( $value ) ? true : 'ID must be an integer',
            required: true,
            type: TypeEnum::Int
        ),
    )
        ->addField(
            new FieldConfigDto(
                name: 'name',
                extractCallback: static fn ( $object ) => $object['name'] ?? null,
                validatorCallback: static fn (
                    $value
                ) => TypeValidator::isString( $value ) && ! empty( trim( $value ) ) ? true : 'Name must be a string and cannot be empty',
                required: true,
                type: TypeEnum::String
            ),
        )
        ->addField(
            new FieldConfigDto(
                name: 'email',
                extractCallback: static fn ( $object ) => $object['email'] ?? null,
                validatorCallback: static fn ( $value ) => TypeValidator::isEmail(
                    $value
                ) ? true : 'Must be a valid email address',
                required: true,
                type: TypeEnum::String
            ),
        )
        ->addField(
            new FieldConfigDto(
                name: 'age',
                extractCallback: static fn ( $object ) => $object['age'] ?? null,
                validatorCallback: static fn ( $value ) => null === $value || (TypeValidator::isInt(
                    $value
                ) && 0 <= $value ) ? true : 'Age must be an integer and non-negative',
                required: false, // age can be null
                isNullable: true,
                type: TypeEnum::Int
            ),
        )
    ;

    // Add all data objects to process
    foreach ( $data as $obj ) {
        $loader->addData( $obj );
    }

    dump( $loader->getData() );

} catch ( Exception $e ) {

}
