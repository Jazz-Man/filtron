<?php

require_once __DIR__.'/../vendor/autoload.php';

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;
use Filtron\Filtron;
use Filtron\Support\TypeValidator;

dump( "=== Advanced FieldConfigDto Validation Example ===\n" );

// Sample data with more complex validation requirements
$products = [
    ['id' => 1, 'name' => 'Laptop', 'price' => 999.99, 'category' => 'Electronics', 'in_stock' => true],
    ['id' => 2, 'name' => 'Book', 'price' => 19.99, 'category' => 'Education', 'in_stock' => false],
    ['id' => 3, 'name' => '', 'price' => -5.00, 'category' => 'Invalid', 'in_stock' => true], // invalid price and name
    ['id' => 4, 'name' => 'T-Shirt', 'price' => 25.50, 'category' => 'Clothing', 'in_stock' => null], // nullable field
    ['id' => 5, 'name' => 'Phone', 'price' => 699.00, 'category' => 'Electronics', 'in_stock' => true],
];

// Define field configurations with custom validators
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
        validator: static function ( $value ) {
            if ( ! TypeValidator::isString( $value ) ) {
                return 'Product name must be a string';
            }

            if ( empty( trim( $value ) ) ) {
                return 'Product name cannot be empty';
            }

            if ( strlen( $value ) < 2 ) {
                return 'Product name must be at least 2 characters';
            }

            if ( strlen( $value ) > 100 ) {
                return 'Product name cannot exceed 100 characters';
            }

            return true;
        }
    ),
    new FieldConfigDto(
        name: 'price',
        type: TypeEnum::Float,
        required: true,
        validator: static function ( $value ) {
            if ( ! TypeValidator::isFloat( $value ) ) {
                return 'Price must be a valid float';
            }

            if ( 0 > $value ) {
                return 'Price cannot be negative';
            }

            if ( 10000 < $value ) {
                return 'Price cannot exceed $10,000';
            }

            return true;
        }
    ),
    new FieldConfigDto(
        name: 'category',
        type: TypeEnum::String,
        required: true,
        validator: static function ( $value ) {
            if ( ! TypeValidator::isString( $value ) ) {
                return 'Category must be a string';
            }

            return TypeValidator::inArray( $value, ['Electronics', 'Clothing', 'Education', 'Home', 'Sports'] )
                ? true : 'Invalid category: must be one of Electronics, Clothing, Education, Home, or Sports';
        }
    ),
    new FieldConfigDto(
        name: 'in_stock',
        type: TypeEnum::Bool,
        required: false,
        isNullable: true, // in_stock can be null
        validator: static fn ( $value ) => null === $value || TypeValidator::isBool( $value ) ? true : 'In stock must be a boolean or null'
    ),
] );

$collection = Filtron::make( $products )
    ->withFieldConfigs( $fieldConfigs )
;

dump( 'Total products: '.count( $products ) );

// Get only valid items
$validProducts = $collection->validateOnly()->toArray();
dump( 'Valid products: '.count( $validProducts ) );

// Get invalid items with their errors
$invalidItems = $collection->validateInvalid()->toArray();
dump( 'Invalid products: '.count( $invalidItems ) );

// Display validation errors for invalid items
foreach ( $invalidItems as $item ) {
    if ( isset( $item['_validation_errors'] ) ) {
        dump( 'Item ID: '.$item['id'] );

        foreach ( $item['_validation_errors'] as $field => $errors ) {
            dump( "  Field '{$field}': ".implode( ', ', $errors ) );
        }
    }
}

// Example of filtering valid items by price
$expensiveValidProducts = $collection
    ->validateOnly()
    ->whereGreaterThan( 'price', 500 )
    ->toArray()
;

dump( "\nExpensive valid products (>$500): ".count( $expensiveValidProducts ) );

foreach ( $expensiveValidProducts as $product ) {
    dump( "- {$product['name']}: \${$product['price']}" );
}

dump( "\n" );
