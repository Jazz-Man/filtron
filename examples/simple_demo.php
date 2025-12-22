<?php

// Simple demonstration of FieldConfigDto functionality

require_once __DIR__.'/../vendor/autoload.php';

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;
use Filtron\Filtron;
use Filtron\Support\TypeValidator;

dump( "=== Simple FieldConfigDto Demo ===\n" );

// Simple data to test with
$data = [
    ['name' => 'Product A', 'price' => 10.99, 'in_stock' => true],
    ['name' => 'Product B', 'price' => 20.50, 'in_stock' => false],
    ['name' => '', 'price' => -5.00, 'in_stock' => true], // invalid name and price
    ['name' => 'Product D', 'price' => 15.75, 'in_stock' => null], // nullable field
];

// Configure field validation
$fieldConfigs = new FieldConfigCollection( [
    new FieldConfigDto(
        name: 'name',
        type: TypeEnum::String,
        required: true,
        validator: static fn ( $value ) => TypeValidator::isString( $value ) && ! empty( trim( $value ) ) ? true : 'Name must be a string and cannot be empty'
    ),
    new FieldConfigDto(
        name: 'price',
        type: TypeEnum::Float,
        required: true,
        validator: static fn ( $value ) => TypeValidator::isFloat( $value ) && 0 <= $value ? true : 'Price must be a float and non-negative'
    ),
    new FieldConfigDto(
        name: 'in_stock',
        type: TypeEnum::Bool,
        required: false,
        isNullable: true
    ),
] );

// Test validation using direct validation
$validItems = [];
$invalidItems = [];

foreach ( $data as $index => $item ) {
    $itemErrors = [];

    foreach ( $fieldConfigs as $fieldName => $fieldConfig ) {
        $value = $item[$fieldName] ?? null;
        $fieldErrors = $fieldConfig->validate( $value );

        if ( ! empty( $fieldErrors ) ) {
            $item['_validation_errors'][$fieldName] = $fieldErrors;
            $invalidItems[] = $item;

            continue 2; // Skip to next item if any field has errors
        }
    }
    $validItems[] = $item; // Item is valid if no fields have errors
}

dump( 'Original items: '.count( $data ) );
dump( 'Valid items: '.count( $validItems ) );
dump( 'Invalid items: '.count( $invalidItems ) );

dump( "\nValid items:" );

foreach ( $validItems as $item ) {
    dump( "  - Name: {$item['name']}, Price: \${$item['price']}, In Stock: ".var_export( $item['in_stock'], true ) );
}

dump( "\nInvalid items:" );

foreach ( $invalidItems as $item ) {
    dump( "  - Name: {$item['name']}, Price: \${$item['price']}, In Stock: ".var_export( $item['in_stock'], true ) );

    if ( isset( $item['_validation_errors'] ) ) {
        foreach ( $item['_validation_errors'] as $field => $errors ) {
            dump( "    Error in {$field}: ".implode( ', ', $errors ) );
        }
    }
}

// Example of filtering with trait methods
dump( "\nProducts with price greater than 15:" );
$expensiveProducts = Filtron::make( $validItems )
    ->whereGreaterThan( 'price', 15 )
    ->toArray()
;

foreach ( $expensiveProducts as $item ) {
    dump( "  - Name: {$item['name']}, Price: \${$item['price']}" );
}

// Example using whereEquals
dump( "\nProducts with in_stock equal to true:" );
$inStockProducts = Filtron::make( $validItems )
    ->whereEquals( 'in_stock', true )
    ->toArray()
;

foreach ( $inStockProducts as $item ) {
    dump( "  - Name: {$item['name']}, In Stock: ".var_export( $item['in_stock'], true ) );
}

// Test that the result matches our expectations
// Product A (valid), Product B (valid), and Product D (valid because in_stock is nullable) = 3 valid
// Product with empty name and negative price = 1 invalid
$expected_valid_count = 3;
$expected_invalid_count = 1;

if ( count( $validItems ) === $expected_valid_count && count( $invalidItems ) === $expected_invalid_count ) {
    echo "\n✅ Test passed! FieldConfigDto validation works as expected.\n";
} else {
    echo "\n❌ Test failed! Expected {$expected_valid_count} valid and {$expected_invalid_count} invalid items.\n";
}

echo "\n";
