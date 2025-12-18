<?php

// Simple demonstration of FieldConfigDto functionality

require_once __DIR__ . '/../vendor/autoload.php';

use Filtron\Filtron;
use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\Type;

echo "=== Simple FieldConfigDto Demo ===\n\n";

// Simple data to test with
$data = [
    ['name' => 'Product A', 'price' => 10.99, 'in_stock' => true],
    ['name' => 'Product B', 'price' => 20.50, 'in_stock' => false],
    ['name' => '', 'price' => -5.00, 'in_stock' => true], // invalid name and price
    ['name' => 'Product D', 'price' => 15.75, 'in_stock' => null], // nullable field
];

// Configure field validation
$fieldConfigs = new FieldConfigCollection([
    new FieldConfigDto(
        name: 'name',
        type: Type::String,
        required: true,
        validator: fn($value) => !empty(trim($value)) ? true : 'Name cannot be empty'
    ),
    new FieldConfigDto(
        name: 'price',
        type: Type::Float,
        required: true,
        validator: fn($value) => $value >= 0 ? true : 'Price must be non-negative'
    ),
    new FieldConfigDto(
        name: 'in_stock',
        type: Type::Bool,
        required: false,
        isNullable: true
    ),
]);

$collection = Filtron::make($data)->withFieldConfigs($fieldConfigs);

// Test validation
$validItems = $collection->validateOnly()->toArray();
$invalidItems = $collection->validateInvalid()->toArray();

echo "Original items: " . count($data) . "\n";
echo "Valid items: " . count($validItems) . "\n";
echo "Invalid items: " . count($invalidItems) . "\n";

echo "\nValid items:\n";
foreach ($validItems as $item) {
    echo "  - Name: {$item['name']}, Price: \${$item['price']}, In Stock: " . var_export($item['in_stock'], true) . "\n";
}

echo "\nInvalid items:\n";
foreach ($invalidItems as $item) {
    echo "  - Name: {$item['name']}, Price: \${$item['price']}, In Stock: " . var_export($item['in_stock'], true) . "\n";
    if (isset($item['_validation_errors'])) {
        foreach ($item['_validation_errors'] as $field => $errors) {
            echo "    Error in {$field}: " . implode(', ', $errors) . "\n";
        }
    }
}

// Example of filtering with trait methods
echo "\nProducts with price greater than 15:\n";
$expensiveProducts = $collection
    ->validateOnly()
    ->whereGreaterThan('price', 15)
    ->toArray();

foreach ($expensiveProducts as $item) {
    echo "  - Name: {$item['name']}, Price: \${$item['price']}\n";
}

// Example using whereEquals
echo "\nProducts with in_stock equal to true:\n";
$inStockProducts = $collection
    ->validateOnly()
    ->whereEquals('in_stock', true)
    ->toArray();

foreach ($inStockProducts as $item) {
    echo "  - Name: {$item['name']}, In Stock: " . var_export($item['in_stock'], true) . "\n";
}

// Test that the result matches our expectations
// Product A (valid), Product B (valid), and Product D (valid because in_stock is nullable) = 3 valid
// Product with empty name and negative price = 1 invalid
$expected_valid_count = 3;
$expected_invalid_count = 1;

if (count($validItems) === $expected_valid_count && count($invalidItems) === $expected_invalid_count) {
    echo "\n✅ Test passed! FieldConfigDto validation works as expected.\n";
} else {
    echo "\n❌ Test failed! Expected {$expected_valid_count} valid and {$expected_invalid_count} invalid items.\n";
}

echo "\n";