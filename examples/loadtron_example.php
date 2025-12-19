<?php

require_once __DIR__.'/../vendor/autoload.php';

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;
use Filtron\Filtron;
use Filtron\Support\DataLoader;
use Filtron\Support\TypeValidator;

dump( "=== Loadtron Example - Separated Data Loading and Validation ===\n" );

// Sample external data sources
$externalObjects = [
    ['id' => 1, 'name' => 'John Doe', 'email' => 'john@example.com', 'age' => 30],
    ['id' => 2, 'name' => 'Jane Smith', 'email' => 'jane@example.com', 'age' => 25],
    ['id' => 3, 'name' => 'Bob Johnson', 'email' => 'invalid-email', 'age' => -5], // invalid email and age
    ['id' => 4, 'name' => '', 'email' => 'empty-name@example.com', 'age' => 40], // empty name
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
        name: 'email',
        type: TypeEnum::String,
        required: true,
        validator: static fn ( $value ) => TypeValidator::isEmail( $value ) ? true : 'Must be a valid email address'
    ),
    new FieldConfigDto(
        name: 'age',
        type: TypeEnum::Int,
        required: true,
        validator: static fn ( $value ) => TypeValidator::isInt( $value ) && 0 <= $value ? true : 'Age must be a non-negative integer'
    ),
] );

// Create Loadtron instance
$loadtron = new DataLoader();

// Add field configurations with callables that extract data from objects
$loadtron->addField( $fieldConfigs->get( 'id' ), static fn ( $object, $fieldConfig ) => $object['id'] ?? null )
    ->addField( $fieldConfigs->get( 'name' ), static fn ( $object, $fieldConfig ) => $object['name'] ?? null )
    ->addField( $fieldConfigs->get( 'email' ), static fn ( $object, $fieldConfig ) => $object['email'] ?? null )
    ->addField( $fieldConfigs->get( 'age' ), static fn ( $object, $fieldConfig ) => $object['age'] ?? null )
;

// Add all data objects to process
foreach ( $externalObjects as $obj ) {
    $loadtron->addData( $obj );
}

// Validate all data
if ( ! $loadtron->validate() ) {
    dump( 'Validation failed. Errors found:' );

    foreach ( $loadtron->getErrors() as $error ) {
        dump( $error );
    }
} else {
    dump( 'All data is valid!' );
}

dump( "\nTotal objects processed: ".count( $externalObjects ) );
dump( 'Valid objects: '.count( $loadtron->getData() ) );
dump( 'Errors found: '.count( $loadtron->getErrors() ) );

// Now get the validated data for use with Filtron
$validatedData = $loadtron->getData();

dump( "\nValid objects after processing:" );

foreach ( $validatedData as $item ) {
    $entity = $item['__entity']; // original entity is preserved
    dump( "- ID: {$item['id']}, Name: {$item['name']}, Email: {$item['email']}, Age: {$item['age']}, Original: ".json_encode( $entity ) );
}

// Now we can use this validated data with Filtron
dump( "\n=== Using validated data with Filtron ===" );

$collection = Filtron::make( $validatedData )
    ->withFieldConfigs( $fieldConfigs )
;

// Perform some filtering operations
$filtered = $collection
    ->whereGreaterThan( 'age', 25 )
    ->toArray()
;

dump( 'Filtered results (age > 25):' );

foreach ( $filtered as $item ) {
    dump( "- Name: {$item['name']}, Age: {$item['age']}" );
}

dump( "\nDone!\n" );
