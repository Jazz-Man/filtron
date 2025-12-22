<?php

require_once __DIR__.'/../vendor/autoload.php';

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;
use Filtron\Filtron;
use Filtron\Support\TypeValidator;

dump( "=== FieldConfigDto with Filtering Example ===\n" );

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
        type: TypeEnum::Int,
        required: true,
        validator: static fn ( $value ) => TypeValidator::isInt( $value ) ? true : 'ID must be an integer'
    ),
    new FieldConfigDto(
        name: 'username',
        type: TypeEnum::String,
        required: true,
        validator: static function ( $value ) {
            if ( ! TypeValidator::isString( $value ) ) {
                return 'Username must be a string';
            }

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
        type: TypeEnum::String,
        required: true,
        validator: static fn ( $value ) => TypeValidator::isEmail( $value ) ? true : 'Must be a valid email address'
    ),
    new FieldConfigDto(
        name: 'age',
        type: TypeEnum::Int,
        required: false,
        isNullable: true,
        validator: static fn ( $value ) => null === $value || ( TypeValidator::isInt( $value ) && 13 <= $value && 120 >= $value ) ? true : 'Age must be an integer between 13 and 120'
    ),
    new FieldConfigDto(
        name: 'status',
        type: TypeEnum::String,
        required: true,
        validator: static function ( $value ) {
            if ( ! TypeValidator::isString( $value ) ) {
                return 'Status must be a string';
            }

            return in_array( $value, ['active', 'inactive', 'pending'], true ) ? true : 'Status must be active, inactive, or pending';
        }
    ),
    new FieldConfigDto(
        name: 'score',
        type: TypeEnum::Int,
        required: true,
        validator: static fn ( $value ) => TypeValidator::isInt( $value ) && 0 <= $value && 100 >= $value ? true : 'Score must be an integer between 0 and 100'
    ),
] );

dump( 'Total users: '.count( $users ) );

// Validate and filter users using direct validation
$validUsers = array_filter( $users, static function ( $user ) use ( $fieldConfigs ) {
    foreach ( $fieldConfigs as $fieldName => $fieldConfig ) {
        $value = $user[$fieldName] ?? null;
        $fieldErrors = $fieldConfig->validate( $value );

        if ( ! empty( $fieldErrors ) ) {
            return false; // User is invalid if any field has errors
        }
    }

    return true; // User is valid if no fields have errors
} );
dump( 'Valid users: '.count( $validUsers ) );

// Filter active users with high scores
$activeHighScorers = Filtron::make( $validUsers )
    ->whereEquals( 'status', 'active' )
    ->whereGreaterThan( 'score', 80 )
    ->orderBy( 'score', 'desc' )
    ->toArray()
;

dump( "\nActive users with scores > 80:" );

foreach ( $activeHighScorers as $user ) {
    dump( "- {$user['username']} (ID: {$user['id']}, Score: {$user['score']})" );
}

// Show users with validation errors
$invalidUsers = [];

foreach ( $users as $index => $user ) {
    $allErrors = [];

    foreach ( $fieldConfigs as $fieldName => $fieldConfig ) {
        $value = $user[$fieldName] ?? null;
        $fieldErrors = $fieldConfig->validate( $value );

        if ( ! empty( $fieldErrors ) ) {
            $allErrors[$fieldName] = $fieldErrors;
        }
    }

    if ( ! empty( $allErrors ) ) {
        $user['_validation_errors'] = $allErrors;
        $invalidUsers[] = $user;
    }
}
dump( "\nUsers with validation errors: ".count( $invalidUsers ) );

foreach ( $invalidUsers as $user ) {
    dump( "User ID {$user['id']} (Username: {$user['username']}):" );

    foreach ( $user['_validation_errors'] as $field => $errors ) {
        dump( "  {$field}: ".implode( ', ', $errors ) );
    }
}

// Example of using select with field configurations
$filteredData = Filtron::make( $validUsers )
    ->whereEquals( 'status', 'active' )
    ->select( 'username', 'email', 'score' )
    ->toArray()
;

dump( "\nSelected fields for active users:" );

foreach ( $filteredData as $user ) {
    dump( "- {$user['username']}, {$user['email']}, Score: {$user['score']}" );
}

// Additional examples of trait methods
dump( "\nUsers with scores between 80 and 90:" );
$between80And90 = Filtron::make( $validUsers )
    ->whereBetween( 'score', 80, 90 )
    ->toArray()
;

foreach ( $between80And90 as $user ) {
    dump( "- {$user['username']}, Score: {$user['score']}" );
}

dump( "\nUsers with scores NOT in the 70-80 range:" );
$notBetween70And80 = Filtron::make( $validUsers )
    ->whereNotBetween( 'score', 70, 80 )
    ->toArray()
;

foreach ( $notBetween70And80 as $user ) {
    dump( "- {$user['username']}, Score: {$user['score']}" );
}

dump( "\nUsers with status NOT equal to 'active':" );
$notActiveUsers = Filtron::make( $validUsers )
    ->whereNotEquals( 'status', 'active' )
    ->toArray()
;

foreach ( $notActiveUsers as $user ) {
    dump( "- {$user['username']}, Status: {$user['status']}" );
}

dump( "\n" );
