<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Filtron\Filtron;
use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\Type;

echo "=== Basic FieldConfigDto Usage Example ===\n\n";

// Sample data
$data = [
    ['id' => 1, 'name' => 'John Doe', 'age' => 35, 'email' => 'john@example.com'],
    ['id' => 2, 'name' => 'Jane Smith', 'age' => 28, 'email' => 'jane@example.com'],
    ['id' => 3, 'name' => 'Bob Johnson', 'age' => 42, 'email' => 'bob@example.com'],
    ['id' => 4, 'name' => 'Alice Brown', 'age' => null, 'email' => 'alice@example.com'], // nullable age
    ['id' => 5, 'name' => '', 'age' => 30, 'email' => 'invalid-email'], // invalid name and email
];

// Define field configurations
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
        validator: fn($value) => !empty(trim($value)) ? true : 'Name cannot be empty'
    ),
    new FieldConfigDto(
        name: 'age',
        type: Type::Int,
        required: false,
        isNullable: true, // age can be null
        validator: fn($value) => $value === null || $value >= 0 ? true : 'Age must be non-negative'
    ),
    new FieldConfigDto(
        name: 'email',
        type: Type::String,
        required: true,
        validator: fn($value) => filter_var($value, FILTER_VALIDATE_EMAIL) !== false ? true : 'Invalid email format'
    ),
]);

// Create Filtron collection with field configurations
$collection = Filtron::make($data)
    ->withFieldConfigs($fieldConfigs);

echo "Original data count: " . count($data) . "\n";

// Get items that pass validation
$validItems = $collection->validateOnly()->toArray();
echo "Valid items count: " . count($validItems) . "\n";

// Display valid items
foreach ($validItems as $item) {
    echo "- Valid item: ID={$item['id']}, Name={$item['name']}, Age={$item['age']}, Email={$item['email']}\n";
}

// Additional filtering examples using trait methods
echo "\nUsers with age greater than 30:\n";
$olderUsers = $collection
    ->validateOnly()
    ->whereGreaterThan('age', 30)
    ->toArray();

foreach ($olderUsers as $item) {
    echo "- ID={$item['id']}, Name={$item['name']}, Age={$item['age']}\n";
}

echo "\nUsers with age between 25 and 35:\n";
$ageBetweenUsers = $collection
    ->validateOnly()
    ->whereBetween('age', 25, 35)
    ->toArray();

foreach ($ageBetweenUsers as $item) {
    echo "- ID={$item['id']}, Name={$item['name']}, Age={$item['age']}\n";
}

// Example with whereEquals
echo "\nUsers with specific email (john@example.com):\n";
$johnUser = $collection
    ->validateOnly()
    ->whereEquals('email', 'john@example.com')
    ->toArray();

foreach ($johnUser as $item) {
    echo "- ID={$item['id']}, Name={$item['name']}, Email={$item['email']}\n";
}

echo "\n";