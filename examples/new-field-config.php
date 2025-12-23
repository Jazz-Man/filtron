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
];

try {

    $fieldConfigs = new FieldConfigCollection();

    $fieldConfigs->add(
        new FieldConfigDto(
            name: 'id',
            validatorCallback: static fn ( $value ) => TypeValidator::isInt( $value ) ? true : 'ID must be an integer',
            type: TypeEnum::Int
        )
    )
        ->add(
            new FieldConfigDto(
                name: 'name',
                validatorCallback: static fn (
                    $value
                ) => TypeValidator::isString( $value ) && ! empty(
                    trim(
                        $value
                    )
                ) ? true : 'Name must be a string and cannot be empty',
                type: TypeEnum::String
            )
        )
        ->add(
            new FieldConfigDto(
                name: 'email',
                extractCallback: static fn ( $object ) => $object['email'] ?? null,
                validatorCallback: static fn ( $value ) => TypeValidator::isEmail(
                    $value
                ) ? true : 'Must be a valid email address',
                type: TypeEnum::String
            ),
        )
        ->add(
            new FieldConfigDto(
                name: 'age',
                extractCallback: static fn ( $object ) => $object['age'] ?? null,
                validatorCallback: static fn ( $value ) => null === $value || ( TypeValidator::isInt(
                    $value
                ) && 0 <= $value ) ? true : 'Age must be an integer and non-negative',
               
                type: TypeEnum::Int
            ),
        )
    ;

    $loader = new DataLoader( originalData: $data, fieldCollection: $fieldConfigs );
    
    $loader->addTestData();

    // Add all data objects to process
    //    foreach ( $data as $obj ) {
    //        $loader->addData( $obj );
    //    }

    dump( $loader );

} catch ( Exception $e ) {

}
