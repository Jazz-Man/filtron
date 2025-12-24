<?php

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\DataObject;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;
use Filtron\Filtron;
use Filtron\FiltronNewMvp;
use Filtron\Support\DataLoader;
use Filtron\Support\TypeValidator;

require_once __DIR__.'/../vendor/autoload.php';

// Sample data
$data = [
    ['id' => 1, 'name' => 'John Doe', 'age' => 35, 'email' => 'john@example.com'],
    ['id' => 2, 'name' => 'Jane Smith', 'age' => 28, 'email' => 'jane@example.com'],
    ['id' => 3, 'name' => 'Bob Johnson', 'age' => 42, 'email' => 'bob@example.com'],
    ['id' => 4, 'name' => 'Alice Brown', 'age' => null, 'email' => 'alice@example.com'], // nullable age
    ['id' => 5, 'name' => 'Mike Anderson', 'age' => 33, 'email' => 'mike@example.com'],
    ['id' => 6, 'name' => 'Sarah Davis', 'age' => 22, 'email' => 'sarah@example.com'],
    ['id' => 7, 'name' => 'Emma Wilson', 'age' => 55, 'email' => 'emma@example.com'],
    ['id' => 8, 'name' => 'Oliver Thompson', 'age' => 19, 'email' => 'oliver@example.com'],
    ['id' => 9, 'name' => 'Isabella Martinez', 'age' => 48, 'email' => 'isabella@example.com'],
    ['id' => 10, 'name' => 'Liam Clinton', 'age' => 15, 'email' => 'liam@example.com'],
    ['id' => 11, 'name' => 'Olivia Taylor', 'age' => 38, 'email' => 'olivia@example.com'],
    ['id' => 12, 'name' => 'Noah Thompson', 'age' => 25, 'email' => 'noah@example.com'],
    ['id' => 13, 'name' => 'Mia Patel', 'age' => 12, 'email' => 'mia@example.com'],
    ['id' => 14, 'name' => 'Ethan Lee', 'age' => 66, 'email' => 'ethan@example.com'],
    ['id' => 15, 'name' => 'Sophia Sanchez', 'age' => 21, 'email' => 'sophia@example.com'],
];

try {

    $fieldConfigs = new FieldConfigCollection();

    $fieldConfigs->add(
        new FieldConfigDto(
            name: 'id',
            //            validatorCallback: static fn ( $value ) => TypeValidator::isInt( $value ) ? true : 'ID must be an integer',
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

    $loader = new DataLoader( source: $data, fieldCollection: $fieldConfigs );


    $filtron = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 5
    );
    

    dump( iterator_to_array($filtron->getIterator()) );

    //    $filtron = new FiltronNewMvp(
    //        originalData: $loader->getIterator(),
    //        fieldCollection: $fieldConfigs,
    //        pageSize: 5
    //    );
    //
    //    $result = $filtron->getPage( 3 );
    //
    //    dump( $result );

} catch ( Exception $e ) {

    dump( $e->getMessage() );

}
