<?php

require_once __DIR__.'/../vendor/autoload.php';

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\Type;
use Filtron\Filtron;
use Filtron\Support\TypeValidator;

dump("=== FieldConfigDto with Filtering Example ===\n");

// Sample user data with various validation criteria
$users = [
    ['id' => 1, 'username' => 'john_doe', 'email' => 'john@example.com', 'age' => 32, 'status' => 'active', 'score' => 85],
    ['id' => 2, 'username' => 'jane_smith', 'email' => 'jane@example.com', 'age' => 27, 'status' => 'active', 'score' => 92],
    ['id' => 3, 'username' => 'bob_j', 'email' => 'invalid-email', 'age' => 45, 'status' => 'inactive', 'score' => 78], // invalid email
    ['id' => 4, 'username' => 'alice_w', 'email' => 'alice@example.com', 'age' => 22, 'status' => 'pending', 'score' => 95],
    ['id' => 5, 'username' => '', 'email' => 'emptyuser@example.com', 'age' => 38, 'status' => 'active', 'score' => 88], // invalid username
    ['id' => 6, 'username' => 'charlie_b', 'email' => 'charlie@example.com', 'age' => null, 'status' => 'active', 'score' => 76], // nullable age
];

// Define field configurations
$fieldConfigs = new FieldConfigCollection( [
    new FieldConfigDto(
        name: 'id',
        type: Type::Int,
        required: true
    ),
    new FieldConfigDto(
        name: 'username',
        type: Type::String,
        required: true,
        validator: static function ( $value ) {
            if ( empty( trim( $value ) ) ) {
                return 'Username cannot be empty';
            }

            if ( strlen( $value ) < 3 ) {
                return 'Username must be at least 3 characters';
            }

            if ( strlen( $value ) > 20 ) {
                return 'Username cannot exceed 20 characters';
            }

            if ( ! preg_match( '/^[a-zA-Z0-9_]+$/', $value ) ) {
                return 'Username can only contain letters, numbers, and underscores';
            }

            return true;
        }
    ),
    new FieldConfigDto(
        name: 'email',
        type: Type::String,
        required: true,
        validator: static fn ( $value ) => filter_var( $value, FILTER_VALIDATE_EMAIL ) !== false ? true : 'Invalid email format'
    ),
    new FieldConfigDto(
        name: 'age',
        type: Type::Int,
        required: false,
        isNullable: true,
        validator: static fn ( $value ) => null === $value || ( 13 <= $value && 120 >= $value ) ? true : 'Age must be between 13 and 120'
    ),
    new FieldConfigDto(
        name: 'status',
        type: Type::String,
        required: true,
        validator: static fn ( $value ) => in_array( $value, ['active', 'inactive', 'pending'], true ) ? true : 'Status must be active, inactive, or pending'
    ),
    new FieldConfigDto(
        name: 'score',
        type: Type::Int,
        required: true,
        validator: static fn ( $value ) => 0 <= $value && 100 >= $value ? true : 'Score must be between 0 and 100'
    ),
] );

$collection = Filtron::make( $users )
    ->withFieldConfigs( $fieldConfigs )
;

echo 'Total users: '.count( $users )."\n";

// Validate and filter users
$validUsers = $collection->validateOnly()->toArray();
echo 'Valid users: '.count( $validUsers )."\n";

// Filter active users with high scores
$activeHighScorers = $collection
    ->validateOnly()
    ->whereEquals( 'status', 'active' )
    ->whereGreaterThan( 'score', 80 )
    ->orderBy( 'score', 'desc' )
    ->toArray()
;

echo "\nActive users with scores > 80:\n";

foreach ( $activeHighScorers as $user ) {
    echo "- {$user['username']} (ID: {$user['id']}, Score: {$user['score']})\n";
}

// Show users with validation errors
$invalidUsers = $collection->validateInvalid()->toArray();
echo "\nUsers with validation errors: ".count( $invalidUsers )."\n";

foreach ( $invalidUsers as $user ) {
    echo "User ID {$user['id']} (Username: {$user['username']}):\n";

    foreach ( $user['_validation_errors'] as $field => $errors ) {
        echo "  {$field}: ".implode( ', ', $errors )."\n";
    }
}

// Example of using select with field configurations
$filteredData = $collection
    ->validateOnly()
    ->whereEquals( 'status', 'active' )
    ->select( 'username', 'email', 'score' )
    ->toArray()
;

echo "\nSelected fields for active users:\n";

foreach ( $filteredData as $user ) {
    echo "- {$user['username']}, {$user['email']}, Score: {$user['score']}\n";
}

// Additional examples of trait methods
echo "\nUsers with scores between 80 and 90:\n";
$between80And90 = $collection
    ->validateOnly()
    ->whereBetween( 'score', 80, 90 )
    ->toArray()
;

foreach ( $between80And90 as $user ) {
    echo "- {$user['username']}, Score: {$user['score']}\n";
}

echo "\nUsers with scores NOT in the 70-80 range:\n";
$notBetween70And80 = $collection
    ->validateOnly()
    ->whereNotBetween( 'score', 70, 80 )
    ->toArray()
;

foreach ( $notBetween70And80 as $user ) {
    echo "- {$user['username']}, Score: {$user['score']}\n";
}

echo "\nUsers with status NOT equal to 'active':\n";
$notActiveUsers = $collection
    ->validateOnly()
    ->whereNotEquals( 'status', 'active' )
    ->toArray()
;

foreach ( $notActiveUsers as $user ) {
    echo "- {$user['username']}, Status: {$user['status']}\n";
}

echo "\n";
