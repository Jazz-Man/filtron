# FieldConfig System - POC Implementation Plan

## Executive Summary

Based on the architectural discussion with Jan, we're focusing on a minimalist MVP approach. This plan outlines a Proof of Concept (POC) implementation of the FieldConfigDto system, focusing only on essential validation functionality without complex abstractions. The goal is to validate the fields-first concept while keeping implementation as simple as possible.

## Core Components

1. **FieldConfigDto** - Simple base class for field configuration (immutable)
2. **Type System** - Using existing Type enum without extensions
3. **Callable Validation** - Simple callable-based validation per field
4. **Error Reporting** - Basic error collection through getErrors() method
5. **Nullable Support** - Explicit support for nullable field values

## POC Workflow

```
1. Field Definition (simple constructor API)
   $fieldConfig = new FieldConfigDto(...);

2. Direct Data Validation 
   Data -> Callable Validation -> Boolean result + Error messages

3. Filter Operations
   Validated Data -> Filter Operations

4. Result Set
   Results
```

## Implementation Approach

### Step 1: Simple FieldConfigDto Class

- Create `FieldConfigDto` class with minimal properties:
  - `name` (string) - Field identifier
  - `type` (?Type enum) - Data type specification (nullable)
  - `validator` (?callable) - Optional custom validation function
  - `required` (bool) - Whether the field is required
  - `isNullable` (bool) - Whether null is an acceptable value
- Make class immutable (readonly in PHP 8.2+)
- Provide simple validation method that returns boolean + error messages
- Use existing Type enum without extensions

### Step 2: Direct Validation Approach

- For each field with validator callable, execute it directly during processing
- Simple error collection through array of error messages
- No complex validation classes or pipelines
- No transformations - data must be in correct format already
- Treat all data sources the same way (no special handling for different sources)

### Step 3: Error Handling

- Simple approach: field validation returns boolean + array of error messages
- Implement `getErrors()` method returning throwables/strings
- If validation fails for a field, exclude entire item from results
- No complex ErrorStack class - just simple arrays of error messages

### Step 4: Nullable Support

- Add explicit nullable support through `isNullable` flag
- Implement clear rules for null handling in validation and filtering:
  - Null values never match in filtering
  - Null values are sorted last regardless of order
  - Fields can be explicitly nullable with clear intent

### Step 5: Core Integration

- Simple integration with existing Filtron functionality
- Use existing Type enum for type validation
- Update filter operations to handle field types
- Ensure filter groups work with configured fields

### Step 6: Testing

- Unit tests for FieldConfigDto basic functionality
- Tests for nullable behavior
- Integration tests with filtering

## Example Implementation

### FieldConfigDto Class Definition
```php
readonly class FieldConfigDto 
{
    public function __construct(
        public string $name,
        public ?Type $type = null,
        public ?callable $validator = null,
        public bool $required = false,
        public bool $isNullable = false
    ) {}

    public function validate(mixed $value): array
    {
        $errors = [];
        
        // Check null handling
        if ($value === null) {
            if (!$this->isNullable) {
                $errors[] = "Field '{$this->name}' cannot be null";
            }
            return $errors;
        }
        
        // Required check
        if ($this->required && ($value === null || $value === '')) {
            $errors[] = "Field '{$this->name}' is required";
        }
        
        // Type validation using existing Type enum
        if ($this->type !== null && !$this->type->validate($value)) {
            $errors[] = "Field '{$this->name}' must be of type {$this->type->name}";
        }
        
        // Custom validator
        if ($this->validator !== null) {
            $validatorResult = ($this->validator)($value);
            if ($validatorResult !== true) {
                // If validator returns string or array, use it as error message(s)
                if (is_string($validatorResult)) {
                    $errors[] = $validatorResult;
                } elseif (is_array($validatorResult)) {
                    $errors = array_merge($errors, $validatorResult);
                } else {
                    $errors[] = "Custom validation failed for '{$this->name}'";
                }
            }
        }
        
        return $errors;
    }
    
    public function isValid(mixed $value): bool
    {
        return empty($this->validate($value));
    }
    
    public function getErrors(mixed $value): array
    {
        return $this->validate($value);
    }
}
```

### Usage Examples

```php
// Text field with validation
$titleField = new FieldConfigDto(
    name: 'title',
    type: Type::String,
    validator: fn($value) => strlen($value) <= 100 ? true : 'Title must not exceed 100 characters',
    required: true
);

// Nullable price field
$priceField = new FieldConfigDto(
    name: 'price',
    type: Type::Float,
    validator: fn($value) => $value >= 0 ? true : 'Price must be non-negative',
    required: false,
    isNullable: true
);

// Status field with enum validation
$statusField = new FieldConfigDto(
    name: 'status',
    type: Type::String,
    validator: fn($value) => in_array($value, ['active', 'inactive', 'pending']) 
        ? true : 'Status must be one of: active, inactive, pending',
    required: true
);

// Simple usage in filter
$result = Filtron::create($data)
    ->withFields([
        $titleField,
        $priceField,
        $statusField
    ])
    ->where('price', '>', 100)
    ->all();
```

## Null Handling Rules

- If a field is not marked as nullable (`isNullable: false`), null values fail validation
- If a field is marked as nullable (`isNullable: true`), null values pass validation
- In filtering operations:
  - Null values never match any comparison (=, >, <, etc.)
  - When sorting, null values are always placed last regardless of sort direction
- Explicit null handling provides intentional flexibility while maintaining data integrity

## POC Success Criteria

1. Simple field configuration works with direct validation
2. Nullable fields are properly supported with clear rules
3. Custom validation via callable works without complex abstraction
4. Basic error reporting provides useful feedback
5. Integration with existing filter operations works smoothly
6. No complex abstractions or over-engineering

## Next Steps

1. Create a simple POC implementation of FieldConfigDto
2. Test basic validation functionality
3. Implement nullable support with clear rules
4. Integrate with Filtron core for filtering
5. Review the POC implementation with Jan
6. Based on POC feedback, refine approach before expanding

The POC will serve as a lightweight experiment to validate our approach and gather feedback before investing in a more comprehensive implementation.
