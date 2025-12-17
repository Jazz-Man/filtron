# Filtron

Flexible PHP framework for filtering, sorting and exploring entity data collections.

Filtron is a lightweight, framework-independent PHP library that provides elegant and powerful data filtering, sorting, and querying capabilities. Built with PHP 8.2+ using SPL iterators (CallbackFilterIterator, LimitIterator) combined with generators for memory-efficient lazy evaluation.

## Features

- Flexible Filtering - Support for 26 comparison operators with SPL CallbackFilterIterator
- Filter Groups - OR/XOR/AND relationships between filters (NEW!)
- Lazy Evaluation - Generator-based processing for memory efficiency
- SPL Architecture - Uses PHP's Standard Library iterators for maintainability
- Fluent API - Chainable methods for readable queries
- Framework Independent - Pure PHP with zero dependencies
- Type Safe - Full PHP 8.2+ type declarations and Enums
- Dot Notation - Access nested array/object properties
- Nested Data Handling - flatMap, pluck, flatten for complex structures
- High Performance - Optimized for both small and large datasets
- Object Mapping - Map to objects with MapField attributes

## Installation

You can install Filtron using Composer:

```bash
composer require growthleads/filtron
```

## Basic Usage

### Creating a Collection

```php
use Filtron\Filtron;

// Create from an array
$collection = Filtron::make([
    ['name' => 'John', 'age' => 25, 'email' => 'john@example.com'],
    ['name' => 'Jane', 'age' => 30, 'email' => 'jane@example.com'],
    ['name' => 'Bob', 'age' => 17, 'email' => 'bob@example.com'],
]);

// Create from a generator factory (for rewindable generators)
$lazyCollection = Filtron::lazy(function () {
    yield ['name' => 'John', 'age' => 25];
    yield ['name' => 'Jane', 'age' => 30];
});

// Create from JSON string
$jsonCollection = Filtron::fromJson('{"users": [{"name": "John", "age": 25}]}');
```

### Filtering Data

Filtron provides a comprehensive set of filtering methods with support for all common comparison operators:

```php
use Filtron\Enums\Comparison;

// Basic filtering
$result = $collection
    ->where('age', Comparison::GreaterThan, 20)
    ->where('name', Comparison::Contains, 'Jo')
    ->toArray();

// Shorthand methods for common comparisons
$result = $collection
    ->whereBetween('age', 18, 30)
    ->whereIn('name', ['John', 'Jane'])
    ->whereNotIn('age', [15, 16, 17])
    ->toArray();

// String operations
$result = $collection
    ->whereStartsWith('email', 'j')
    ->whereEndsWith('email', '@example.com')
    ->whereContains('name', 'an')
    ->toArray();

// Numeric operations
$result = $collection
    ->whereGreaterThan('age', 18)
    ->whereGreaterThanOrEqual('age', 25)
    ->whereLesserThan('age', 65)
    ->whereLesserThanOrEqual('age', 65)
    ->toArray();

// Type operations
$result = $collection
    ->whereIsInt('age')
    ->whereIsFloat('score')
    ->whereIsNumeric('id')
    ->toArray();

// Null checks
$result = $collection
    ->whereNull('phone_number')
    ->whereNotNull('email')
    ->toArray();

// Regular expressions
$result = $collection
    ->whereRegexp('email', '/^[^@]+@[^@]+\.[^@]+$/')
    ->whereNotRegexp('name', '/^\d+$/')
    ->toArray();
```

### Filter Groups

Filtron supports complex filter combinations using AND, OR, and XOR relationships:

```php
// AND group - all filters must match
$result = $collection->andGroup(function ($group) {
    $group->whereGreaterThan('age', 20);
    $group->whereContains('email', 'example.com');
})->toArray();

// OR group - at least one filter must match
$result = $collection->orGroup(function ($group) {
    $group->whereStartsWith('name', 'J');
    $group->where('age', Comparison::LesserThan, 18);
})->toArray();

// XOR group - exactly one filter must match
$result = $collection->xorGroup(function ($group) {
    $group->where('status', Comparison::Equals, 'active');
    $group->where('status', Comparison::Equals, 'inactive');
})->toArray();

// Nested groups for complex logic
$result = $collection->andGroup(function ($group) {
    $group->orGroup(function ($subGroup) {
        $subGroup->where('age', Comparison::LesserThan, 18);
        $subGroup->where('age', Comparison::GreaterThan, 65);
    });
    $group->where('status', Comparison::Equals, 'active');
})->toArray();
```

### Transformation Methods

Transform your data using various mapping and extraction methods:

```php
// Map values to new forms
$mapped = $collection->map(function ($item) {
    return [
        'name' => strtoupper($item['name']),
        'age_group' => $item['age'] >= 18 ? 'adult' : 'minor'
    ];
})->toArray();

// Flat map nested arrays
$nestedData = Filtron::make([
    ['items' => [1, 2, 3]],
    ['items' => [4, 5, 6]]
]);
$flattened = $nestedData->flatMap(function ($item) {
    return $item['items'];
})->toArray(); // [1, 2, 3, 4, 5, 6]

// Extract specific fields
$extracted = $collection->select('name', 'email')->toArray();

// Extract nested fields using dot notation
$emails = $collection->pluck('contact.email')->toArray();
```

### Object Mapping with MapField

Convert your data arrays to strongly-typed objects using PHP attributes:

```php
use Filtron\Attributes\MapField;

class User {
    #[MapField('user_id', required: true)]
    public int $id;

    #[MapField('user.name', trim: true)]
    public string $name;

    #[MapField('user.profile.age', strict: true)]
    public int $age;

    #[MapField('user.email', default: 'no-email@example.com')]
    public string $email;
}

// Map array data to User objects
$users = Filtron::make($data)->mapToClass(User::class)->toArray();
```

### Utility Methods

Various utility methods for common collection operations:

```php
// Pagination
$pageOne = $collection->skip(0)->take(10)->toArray();
$pageTwo = $collection->skip(10)->take(10)->toArray();

// Or using offset/limit
$results = $collection->offset(10)->limit(5)->toArray();

// Custom filtering with callbacks
$customFiltered = $collection->whereCallback(function ($item) {
    return strlen($item['name']) > 3;
})->toArray();

// Iterating through results
$collection->each(function ($item, $index) {
    echo "Processing item {$index}: {$item['name']}\n";
});

// Count operations
$count = $collection->count();
$hasResults = $collection->isNotEmpty();
$isEmpty = $collection->isEmpty();
$first = $collection->first();
```

### Sorting

Sort results by fields with ascending or descending order:

```php
// Ascending order (default)
$sorted = $collection->orderBy('age')->toArray();

// Descending order
$sorted = $collection->orderBy('age', 'desc')->toArray();

// Or using shorthand method
$sorted = $collection->orderBy('name', 'desc')->toArray();
```

### Working with Nested Data

Handle complex nested structures with dot notation:

```php
$nestedCollection = Filtron::make([
    ['user' => ['name' => 'John', 'address' => ['city' => 'New York']]],
    ['user' => ['name' => 'Jane', 'address' => ['city' => 'Los Angeles']]],
]);

// Filter by nested field
$filtered = $nestedCollection->where('user.address.city', Comparison::Equals, 'New York')->toArray();

// Extract nested field values
$cities = $nestedCollection->pluck('user.address.city')->toArray();

// Select specific nested fields
$selected = $nestedCollection->select('user.name', 'user.address.city')->toArray();
```

### Flattening Arrays

Flatten nested arrays with configurable depth:

```php
$nested = Filtron::make([
    [1, [2, [3, 4]]],
    [5, [6, [7, 8]]]
]);

// Shallow flatten (depth 1)
$shallow = $nested->flatten(1)->toArray(); // [1, [2, [3, 4]], 5, [6, [7, 8]]]

// Deep flatten (depth 2)
$deep = $nested->flatten(2)->toArray(); // [1, 2, [3, 4], 5, 6, [7, 8]]

// Fully flatten (default depth)
$full = $nested->flatten()->toArray(); // [1, 2, 3, 4, 5, 6, 7, 8]
```

### Error Handling

Filtron provides proper error handling for JSON operations:

```php
use Filtron\Exceptions\InvalidJsonException;

try {
    $collection = Filtron::fromJson('{"invalid": json}');
} catch (InvalidJsonException $e) {
    echo "Invalid JSON: " . $e->getMessage();
}
```

## Advanced Usage

### Custom Comparison Operators

Create custom comparison logic:

```php
use Filtron\Enums\Comparison;

// Using the raw Comparison enum
$result = $collection->where('field', Comparison::Equals, 'value')->toArray();

// Available comparison options:
// Comparison::Equals, Comparison::NotEquals, Comparison::GreaterThan,
// Comparison::GreaterThanOrEqual, Comparison::LesserThan, Comparison::LesserThanOrEqual,
// Comparison::Between, Comparison::NotBetween, Comparison::In, Comparison::NotIn,
// Comparison::Regexp, Comparison::NotRegexp, Comparison::Contains,
// Comparison::NotContain, Comparison::StartsWith, Comparison::EndsWith,
// Comparison::IsNull, Comparison::IsNotNull, Comparison::IsInt, Comparison::IsFloat,
// Comparison::IsNumeric, Comparison::IsNotInt, Comparison::IsNotFloat, Comparison::IsNotNumeric
```

### Memory Efficient Processing

Filtron uses SPL iterators and generators for memory-efficient processing:

```php
// Process large datasets efficiently
$largeDataset = Filtron::lazy(function () {
    for ($i = 0; $i < 1000000; $i++) {
        yield ['id' => $i, 'value' => rand(1, 100)];
    }
});

// Only processes items as they are accessed
$filtered = $largeDataset->where('value', Comparison::GreaterThan, 50);
foreach ($filtered as $item) {
    // Process each item without loading entire dataset into memory
    echo $item['id'] . "\n";
    if ($item['id'] > 100) break; // Early termination
}
```

## Testing

Filtron includes comprehensive test coverage:

```bash
composer run tests
```
