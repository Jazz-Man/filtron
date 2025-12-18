<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Filtron\Filtron;
use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\Type;
use Filtron\Enums\Comparison;

echo "=== Advanced FieldConfigDto Validation Example ===\n\n";

// Sample data with more complex validation requirements
$products = [
    ['id' => 1, 'name' => 'Laptop', 'price' => 999.99, 'category' => 'Electronics', 'in_stock' => true],
    ['id' => 2, 'name' => 'Book', 'price' => 19.99, 'category' => 'Education', 'in_stock' => false],
    ['id' => 3, 'name' => '', 'price' => -5.00, 'category' => 'Invalid', 'in_stock' => true], // invalid price and name
    ['id' => 4, 'name' => 'T-Shirt', 'price' => 25.50, 'category' => 'Clothing', 'in_stock' => null], // nullable field
    ['id' => 5, 'name' => 'Phone', 'price' => 699.00, 'category' => 'Electronics', 'in_stock' => true],
];

// Define field configurations with custom validators
$fieldConfigs = new FieldConfigCollection([
    new FieldConfigDto(
        name: 'id',
        type: Type::Int,
        required: true
    ),
    new FieldConfigDto(
        name: 'name',
        type: Type::String,
        required: true,
        validator: function($value) {
            if (empty(trim($value))) {
                return 'Product name cannot be empty';
            }
            if (strlen($value) < 2) {
                return 'Product name must be at least 2 characters';
            }
            if (strlen($value) > 100) {
                return 'Product name cannot exceed 100 characters';
            }
            return true;
        }
    ),
    new FieldConfigDto(
        name: 'price',
        type: Type::Float,
        required: true,
        validator: function($value) {
            if ($value < 0) {
                return 'Price cannot be negative';
            }
            if ($value > 10000) {
                return 'Price cannot exceed $10,000';
            }
            return true;
        }
    ),
    new FieldConfigDto(
        name: 'category',
        type: Type::String,
        required: true,
        validator: fn($value) => in_array($value, ['Electronics', 'Clothing', 'Education', 'Home', 'Sports'])
            ? true : 'Invalid category: must be one of Electronics, Clothing, Education, Home, or Sports'
    ),
    new FieldConfigDto(
        name: 'in_stock',
        type: Type::Bool,
        required: false,
        isNullable: true // in_stock can be null
    ),
]);

$collection = Filtron::make($products)
    ->withFieldConfigs($fieldConfigs);

echo "Total products: " . count($products) . "\n";

// Get only valid items
$validProducts = $collection->validateOnly()->toArray();
echo "Valid products: " . count($validProducts) . "\n";

// Get invalid items with their errors
$invalidItems = $collection->validateInvalid()->toArray();
echo "Invalid products: " . count($invalidItems) . "\n";

// Display validation errors for invalid items
foreach ($invalidItems as $item) {
    if (isset($item['_validation_errors'])) {
        echo "Item ID: " . $item['id'] . "\n";
        foreach ($item['_validation_errors'] as $field => $errors) {
            echo "  Field '$field': " . implode(', ', $errors) . "\n";
        }
    }
}

// Example of filtering valid items by price
$expensiveValidProducts = $collection
    ->validateOnly()
    ->whereGreaterThan('price', 500)
    ->toArray();

echo "\nExpensive valid products (>$500): " . count($expensiveValidProducts) . "\n";
foreach ($expensiveValidProducts as $product) {
    echo "- {$product['name']}: \${$product['price']}\n";
}

echo "\n";