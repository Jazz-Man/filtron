# Filtron



Flexible PHP framework for filtering, sorting and exploring entity data collections.

Filtron is a lightweight, framework-independent PHP library that provides elegant and powerful data filtering, sorting, and querying capabilities. Built with PHP 8.2+ using SPL iterators (CallbackFilterIterator, LimitIterator) combined with generators for memory-efficient lazy evaluation.

## Features

- Flexible Filtering - Support for 26+ comparison operators with SPL CallbackFilterIterator
- Filter Groups - OR/XOR/AND relationships between filters
- Lazy Evaluation - Generator-based processing for memory efficiency
- SPL Architecture - Uses PHP's Standard Library iterators for maintainability
- Immutable Design - Each method returns a new instance
- Fluent API - Chainable methods for readable queries
- Framework Independent - Pure PHP with zero dependencies
- Type Safe - Full PHP 8.2+ type declarations and Enums
- Field Configuration System - Required field validation and extraction setup
- Dot Notation - Access nested array/object properties
- High Performance - Optimized for both small and large datasets
- Comprehensive Pagination - Built-in pagination with detailed metadata

## Installation

You can install Filtron using Composer:

```bash
composer require growthleads/filtron
```

## Basic Usage

### Creating a Collection

Filtron requires field configuration for data validation and extraction. Here's how to set it up:

```php
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Validation\TypeEnum;
use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;

// Define field configurations
$fieldConfigs = new FieldConfigCollection();
$fieldConfigs->add(new FieldConfigDto(name: 'name', type: TypeEnum::String))
             ->add(new FieldConfigDto(name: 'age', type: TypeEnum::Int))
             ->add(new FieldConfigDto(name: 'email', type: TypeEnum::String));

// Create a data loader with your data and field configurations
$loader = new DataLoader(
    source: [
        ['name' => 'John', 'age' => 25, 'email' => 'john@example.com'],
        ['name' => 'Jane', 'age' => 30, 'email' => 'jane@example.com'],
        ['name' => 'Bob', 'age' => 17, 'email' => 'bob@example.com'],
    ],
    fieldCollection: $fieldConfigs
);

// Create the Filtron instance
$collection = Filtron::make(
    dataLoader: $loader,
    fieldCollection: $fieldConfigs,
    pageSize: 10
);
```

### Filtering Data

Filtron provides a comprehensive set of filtering methods with support for all common comparison operators:

```php
use Filtron\Filtering\ComparisonEnum;

// Basic filtering
$result = $collection
    ->where('age', ComparisonEnum::GreaterThan, 20)
    ->where('name', ComparisonEnum::Contains, 'Jo')
    ->getPage(1); // Returns FilteredResult with pagination data

// Shorthand methods for common comparisons
$result = $collection
    ->whereBetween('age', 18, 30)
    ->whereIn('name', ['John', 'Jane'])
    ->whereNotIn('age', [15, 16, 17])
    ->getPage(1);

// String operations
$result = $collection
    ->whereStartsWith('email', 'j')
    ->whereEndsWith('email', '@example.com')
    ->whereContains('name', 'an')
    ->getPage(1);

// Numeric operations
$result = $collection
    ->whereGreaterThan('age', 18)
    ->whereGreaterThanOrEqual('age', 25)
    ->whereLesserThan('age', 65)
    ->whereLesserThanOrEqual('age', 65)
    ->getPage(1);

// Type operations
$result = $collection
    ->whereIsInt('age')
    ->whereIsFloat('score')
    ->whereIsNumeric('id')
    ->getPage(1);

// Null checks
$result = $collection
    ->whereNull('phone_number')
    ->whereNotNull('email')
    ->getPage(1);

// Regular expressions
$result = $collection
    ->whereRegexp('email', '/^[^@]+@[^@]+\.[^@]+$/')
    ->whereNotRegexp('name', '/^\d+$/')
    ->getPage(1);
```

### Filter Groups

Filtron supports complex filter combinations using AND, OR, and XOR relationships:

```php
// AND group - all filters must match
$result = $collection->andGroup(function ($group) {
    $group->whereGreaterThan('age', 20);
    $group->whereContains('email', 'example.com');
})->getPage(1);

// OR group - at least one filter must match
$result = $collection->orGroup(function ($group) {
    $group->whereStartsWith('name', 'J');
    $group->where('age', ComparisonEnum::LesserThan, 18);
})->getPage(1);

// XOR group - exactly one filter must match
$result = $collection->xorGroup(function ($group) {
    $group->where('status', ComparisonEnum::Equals, 'active');
    $group->where('status', ComparisonEnum::Equals, 'inactive');
})->getPage(1);

// Nested groups for complex logic
$result = $collection->andGroup(function ($group) {
    $group->orGroup(function ($subGroup) {
        $subGroup->where('age', ComparisonEnum::LesserThan, 18);
        $subGroup->where('age', ComparisonEnum::GreaterThan, 65);
    });
    $group->where('status', ComparisonEnum::Equals, 'active');
})->getPage(1);
```

### Sorting

Sort results by fields with ascending or descending order:

```php
// Ascending order (default)
$sorted = $collection->orderBy('age')->getPage(1);

// Descending order
$sorted = $collection->orderBy('age', 'desc')->getPage(1);

// Or using shorthand method
$sorted = $collection->orderBy('name', 'desc')->getPage(1);
```

### Pagination

Filtron provides comprehensive pagination through the getPage() method:

```php
// Get first page with 10 items per page
$pageOne = $collection->getPage(1);

// Access pagination information
echo "Current page: " . $pageOne->currentPage . "\n";
echo "Total pages: " . $pageOne->totalPages . "\n";
echo "Total items: " . $pageOne->totalItems . "\n";
echo "Items on page: " . $pageOne->itemsOnPage . "\n";
echo "Has next page: " . ($pageOne->hasNext ? 'Yes' : 'No') . "\n";
echo "Next page number: " . $pageOne->nextPage . "\n";
echo "Data: " . print_r($pageOne->data, true) . "\n";
```

### Working with Nested Data

Handle complex nested structures with dot notation:

```php
$nestedCollection = Filtron::make(
    dataLoader: new DataLoader(
        source: [
            ['user' => ['name' => 'John', 'address' => ['city' => 'New York']]],
            ['user' => ['name' => 'Jane', 'address' => ['city' => 'Los Angeles']]],
        ],
        fieldCollection: $fieldConfigs
    ),
    fieldCollection: $fieldConfigs
);

// Filter by nested field
$filtered = $nestedCollection->where('user.address.city', ComparisonEnum::Equals, 'New York')->getPage(1);

// Access the filtered data
$filteredData = $filtered->data;
```

## Advanced Usage

### Custom Field Configuration

You can define custom field configurations with validation callbacks:

```php
use Filtron\Data\FieldConfigDto;
use Filtron\Validation\TypeValidator;

$fieldConfigs->add(
    new FieldConfigDto(
        name: 'email',
        extractCallback: static fn ($object) => $object['email'] ?? null,
        validatorCallback: static fn ($value) => TypeValidator::isEmail($value) 
            ? true 
            : 'Must be a valid email address',
        type: TypeEnum::String
    )
);
```

### Custom Comparison Operators

Create custom comparison logic:

```php
use Filtron\Filtering\ComparisonEnum;

// Using the raw ComparisonEnum
$result = $collection->where('field', ComparisonEnum::Equals, 'value')->getPage(1);

// Available comparison options:
// ComparisonEnum::Equals, ComparisonEnum::NotEquals, ComparisonEnum::GreaterThan,
// ComparisonEnum::GreaterThanOrEqual, ComparisonEnum::LesserThan, ComparisonEnum::LesserThanOrEqual,
// ComparisonEnum::Between, ComparisonEnum::NotBetween, ComparisonEnum::In, ComparisonEnum::NotIn,
// ComparisonEnum::Regexp, ComparisonEnum::NotRegexp, ComparisonEnum::Contains,
// ComparisonEnum::NotContain, ComparisonEnum::StartsWith, ComparisonEnum::EndsWith,
// ComparisonEnum::IsNull, ComparisonEnum::IsNotNull, ComparisonEnum::IsInt, ComparisonEnum::IsFloat,
// ComparisonEnum::IsNumeric, ComparisonEnum::IsNotInt, ComparisonEnum::IsNotFloat, ComparisonEnum::IsNotNumeric
```

### Memory Efficient Processing

Filtron uses SPL iterators and generators for memory-efficient processing:

```php
// Process large datasets efficiently with field configuration
$fieldConfigs = new FieldConfigCollection();
$fieldConfigs->add(new FieldConfigDto(name: 'id', type: TypeEnum::Int))
             ->add(new FieldConfigDto(name: 'value', type: TypeEnum::Int));

$loader = new DataLoader(
    source: function () {
        for ($i = 0; $i < 1000000; $i++) {
            yield ['id' => $i, 'value' => rand(1, 100)];
        }
    },
    fieldCollection: $fieldConfigs
);

$largeDataset = Filtron::make(
    dataLoader: $loader,
    fieldCollection: $fieldConfigs
);

// Only processes items when getPage() is called
$filtered = $largeDataset->where('value', ComparisonEnum::GreaterThan, 50);
$result = $filtered->getPage(1); // Process first page of results
```

## Testing

Filtron includes comprehensive test coverage:

```bash
composer run tests
```
