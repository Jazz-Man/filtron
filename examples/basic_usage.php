<?php

require_once __DIR__.'/../vendor/autoload.php';

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;
use Filtron\Filtron;
use Filtron\Support\TypeValidator;

dump( "=== Basic FieldConfigDto Usage Example ===\n" );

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

// Get items that pass validation using direct validation
$validItems = array_filter($data, function ($item) use ($fieldConfigs) {
    foreach ($fieldConfigs as $fieldName => $fieldConfig) {
        $value = $item[$fieldName] ?? null;
        $fieldErrors = $fieldConfig->validate($value);

        if (!empty($fieldErrors)) {
            return false; // Item is invalid if any field has errors
        }
    }
    return true; // Item is valid if no fields have errors
});
dump( 'Original data count: '.count( $data ) );
dump( 'Valid items count: '.count( $validItems ) );

// Display valid items
foreach ( $validItems as $item ) {
    dump( "- Valid item: ID={$item['id']}, Name={$item['name']}, Age={$item['age']}, Email={$item['email']}" );
}

// Additional filtering examples using trait methods
dump( "\nUsers with age greater than 30:" );
$validItems = $validatorService->getValidItems($data);
$olderUsers = Filtron::make($validItems)
    ->whereGreaterThan( 'age', 30 )
    ->toArray()
;

foreach ( $olderUsers as $item ) {
    dump( "- ID={$item['id']}, Name={$item['name']}, Age={$item['age']}" );
}

dump( "\nUsers with age between 25 and 35:" );
$ageBetweenUsers = Filtron::make($validItems)
    ->whereBetween( 'age', 25, 35 )
    ->toArray()
;

foreach ( $ageBetweenUsers as $item ) {
    dump( "- ID={$item['id']}, Name={$item['name']}, Age={$item['age']}" );
}

// Example with whereEquals
dump( "\nUsers with specific email (john@example.com):" );
$johnUser = Filtron::make($validItems)
    ->whereEquals( 'email', 'john@example.com' )
    ->toArray()
;

foreach ( $johnUser as $item ) {
    dump( "- ID={$item['id']}, Name={$item['name']}, Email={$item['email']}" );
}

dump( "\n" );
