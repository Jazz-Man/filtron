<?php

declare( strict_types=1 );

require_once __DIR__.'/../vendor/autoload.php';

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\Comparison;
use Filtron\Enums\TypeEnum;
use Filtron\Filtron;
use Filtron\Support\DataLoader;
use Filtron\Support\TypeValidator;

/**
 * A complete end-to-end example demonstrating the MVP implementation with full validation.
 * This simulates a real-world scenario where external data is loaded, validated,
 * and then processed with Filtron for filtering operations.
 */

// Simulate external data sources (e.g., API responses, database records)
$externalDataSources = [
    // Valid records
    ['id' => 1, 'name' => 'John Doe', 'email' => 'john@example.com', 'age' => 35, 'status' => 'active', 'balance' => 1250.75],
    ['id' => 2, 'name' => 'Jane Smith', 'email' => 'jane@example.com', 'age' => 28, 'status' => 'active', 'balance' => 500.00],
    ['id' => 3, 'name' => 'Bob Johnson', 'email' => 'bob@example.com', 'age' => 42, 'status' => 'inactive', 'balance' => 0.00],

    // Invalid records that should be filtered out during validation
    ['id' => 4, 'name' => '', 'email' => 'invalid-email', 'age' => -5, 'status' => 'pending', 'balance' => -100.00], // Invalid: empty name, invalid email, negative age, negative balance
    ['id' => 5, 'name' => 'Alice Brown', 'email' => 'alice@example.com', 'age' => 32, 'status' => 'active', 'balance' => 2500.50],
    ['id' => 6, 'name' => 'Charlie Wilson', 'email' => 'charlie@example.com', 'age' => 24, 'status' => 'pending', 'balance' => 50.25],
    ['id' => 7, 'name' => 'Diana Davis', 'email' => 'invalid-format', 'age' => 38, 'status' => 'active', 'balance' => -25.00], // Invalid: invalid email, negative balance
    ['id' => 8, 'name' => 'Evan Miller', 'email' => 'evan@example.com', 'age' => 17, 'status' => 'active', 'balance' => 75.00], // Valid but under 18
    ['id' => 9, 'name' => 'Fiona Garcia', 'email' => 'fiona@example.com', 'age' => 31, 'status' => 'suspended', 'balance' => 1200.00],
    ['id' => 10, 'name' => 'George Lee', 'email' => 'george@example.com', 'age' => 55, 'status' => 'active', 'balance' => 3200.75],
];

// Define field configurations with custom validators
$fieldConfigs = new FieldConfigCollection( [
    new FieldConfigDto(
        name: 'id',
        type: TypeEnum::Int,
        required: true,
        validator: static fn ( $value ) => TypeValidator::isInt( $value ) && 0 < $value ? true : 'ID must be a positive integer'
    ),
    new FieldConfigDto(
        name: 'name',
        type: TypeEnum::String,
        required: true,
        validator: static fn ( $value ) => TypeValidator::isString( $value ) && ! empty( trim( $value ) ) && strlen( $value ) <= 100
            ? true : 'Name must be a string, cannot be empty, and must not exceed 100 characters'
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
        validator: static fn ( $value ) => TypeValidator::isInt( $value ) && 0 <= $value && 150 >= $value
            ? true : 'Age must be a non-negative integer between 0 and 150'
    ),
    new FieldConfigDto(
        name: 'status',
        type: TypeEnum::String,
        required: true,
        validator: static fn ( $value ) => in_array( $value, ['active', 'inactive', 'pending', 'suspended'], true )
            ? true : 'Status must be one of: active, inactive, pending, suspended'
    ),
    new FieldConfigDto(
        name: 'balance',
        type: TypeEnum::Float,
        required: true,
        validator: static fn ( $value ) => TypeValidator::isFloat( $value ) && 0 <= $value
            ? true : 'Balance must be a non-negative float value'
    ),
] );

// Use Loadtron to load and validate the external data
$loader = new DataLoader();

// Add field configurations with extraction functions
$loader->addField( $fieldConfigs->get( 'id' ), static fn ( $object, $fieldConfig ) => $object['id'] ?? null )
    ->addField( $fieldConfigs->get( 'name' ), static fn ( $object, $fieldConfig ) => $object['name'] ?? null )
    ->addField( $fieldConfigs->get( 'email' ), static fn ( $object, $fieldConfig ) => $object['email'] ?? null )
    ->addField( $fieldConfigs->get( 'age' ), static fn ( $object, $fieldConfig ) => $object['age'] ?? null )
    ->addField( $fieldConfigs->get( 'status' ), static fn ( $object, $fieldConfig ) => $object['status'] ?? null )
    ->addField( $fieldConfigs->get( 'balance' ), static fn ( $object, $fieldConfig ) => $object['balance'] ?? null )
;

// Add all external data sources to be processed
foreach ( $externalDataSources as $data ) {
    $loader->addData( $data );
}

// Validate the loaded data
if ( ! $loader->validate() ) {
    echo 'Validation failed. Found '.count( $loader->getErrors() )." invalid records.\n";

    // Output validation errors
    foreach ( $loader->getErrors() as $index => $error ) {
        echo 'Error in record '.( $index + 1 ).": \n";

        foreach ( $error as $field => $messages ) {
            echo "  - Field '{$field}': ".implode( ', ', $messages )."\n";
        }
        echo "\n";
    }
} else {
    echo "All data is valid!\n";
}

echo "\n";
echo 'Loaded '.count( $externalDataSources )." records from external sources\n";
echo 'Valid records after validation: '.count( $loader->getData() )."\n";
echo 'Invalid records: '.count( $loader->getErrors() )."\n";

// Get the validated data to work with Filtron
$validatedData = $loader->getData();

// Now use Filtron to filter and process the validated data
echo "\n=== Using Filtron with Validated Data ===\n";

$collection = Filtron::make( $validatedData )
    ->withFieldConfigs( $fieldConfigs )
;

// Example 1: Filter active users with balance > 1000
$highValueActiveUsers = $collection
    ->validateOnly() // Ensure data is valid (though already validated by Loadtron)
    ->whereEquals( 'status', 'active' )
    ->whereGreaterThan( 'balance', 1000 )
    ->orderBy( 'balance', 'desc' )
    ->toArray()
;

echo "\nHigh-value active users (balance > 1000):\n";

foreach ( $highValueActiveUsers as $user ) {
    echo "- {$user['name']}: \${$user['balance']} (Age: {$user['age']})\n";
}

// Example 2: Filter adult users (age >= 18) with specific statuses
$adultUsers = Filtron::make( $validatedData )
    ->withFieldConfigs( $fieldConfigs )
    ->validateOnly()
    ->whereGreaterThanOrEqual( 'age', 18 )
    ->whereIn( 'status', ['active', 'pending'] )
    ->select( 'name', 'age', 'status', 'balance' )
    ->toArray()
;

echo "\nAdult users (age >= 18) with active/pending status:\n";

foreach ( $adultUsers as $user ) {
    echo "- {$user['name']}: Age {$user['age']}, Status: {$user['status']}, Balance: \${$user['balance']}\n";
}

// Example 3: Users with email from a specific domain
$usersWithSpecificDomain = Filtron::make( $validatedData )
    ->withFieldConfigs( $fieldConfigs )
    ->validateOnly()
    ->where( 'email', ComparisonEnum::EndsWith, '@example.com' )
    ->toArray()
;

echo "\nUsers with example.com email domain:\n";

foreach ( $usersWithSpecificDomain as $user ) {
    echo "- {$user['name']}: {$user['email']}\n";
}

// Example 4: Using a simple OR group - (active status OR age > 50) AND balance > 500
$complexFilter = Filtron::make( $validatedData )
    ->withFieldConfigs( $fieldConfigs )
    ->validateOnly()
    ->orGroup( static function ( $group ): void {
        $group->whereEquals( 'status', 'active' );
        $group->whereGreaterThan( 'age', 50 );
    } )
    ->whereGreaterThan( 'balance', 500 )
    ->toArray()
;

echo "\nComplex filter results (active OR age > 50) AND balance > 500:\n";

foreach ( $complexFilter as $user ) {
    echo "- {$user['name']}: Status: {$user['status']}, Age: {$user['age']}, Balance: \${$user['balance']}\n";
}

// Example 5: Show invalid records for debugging/admin purposes
$allDataCollection = Filtron::make( $externalDataSources )
    ->withFieldConfigs( $fieldConfigs )
;

$invalidRecords = $allDataCollection
    ->validateInvalid() // Get items that fail validation
    ->toArray()
;

echo "\nInvalid records with validation errors:\n";

foreach ( $invalidRecords as $item ) {
    if ( isset( $item['_validation_errors'] ) ) {
        echo "- Record ID: {$item['id']} - Name: {$item['name']}\n";

        foreach ( $item['_validation_errors'] as $field => $errors ) {
            echo "    Field '{$field}': ".implode( ', ', $errors )."\n";
        }
        echo "\n";
    }
}

echo "\nEnd-to-end MVP completed successfully!\n";
echo "Data was loaded, validated separately using Loadtron, then processed with Filtron for various filtering operations.\n";
