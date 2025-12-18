# FieldConfig System - Technical Implementation Plan

## Executive Summary

Based on the architectural refinement, we're shifting from a "data-first" to a "fields-first" approach. This plan outlines the complete technical implementation of the FieldConfig system that enables Filtron to work with both regular and external data sources while maintaining performance and validation requirements. As a POC project, the system must follow project standards with a unified AbstractFieldConfig architecture that supports both regular and external field types with lazy validation.

## Architecture Overview

### Core Components
1. **AbstractFieldConfig** - Unified base abstract class for field configuration supporting both regular and external fields
2. **Concrete field type classes** - Specific implementations (Text, Number, Date, etc.) extending AbstractFieldConfig
3. **FieldDataLoaderInterface** - Interface for external data loading with batching support
4. **ErrorStack** - Class for collecting validation errors during lazy iteration
5. **Lazy Validation Service** - Validates field data during access/usage via generators
6. **FieldConfigProcessor** - Integrates configured fields with Filtron core using existing SPL patterns

### New Workflow Architecture
```
1. Field Definition (fluent API)
   ->withField($fieldConfig)
   ->withField($externalFieldConfig)

2. Data Access & Validation (lazy during yield)
   Data -> Field Access -> Validation -> ErrorStack Collection

3. Filter/Sort/Pagination Application
   Validated Data -> Filter Operations

4. Result Set with Metadata
   Results -> Pagination Info
```

## Detailed Implementation Plan

### Phase 1: Abstract FieldConfig Infrastructure

#### 1.1 Unified AbstractFieldConfig Base Class Implementation
- Create abstract `AbstractFieldConfig` class with properties:
  - `name` (string) - Field identifier
  - `type` (Type enum) - Data type specification (strict, non-nullable types only)
  - `fieldPath` (string|null) - Dot notation path for regular fields (null for external)
  - `loader` (callable|FieldDataLoaderInterface|null) - Data loader for external fields
  - `identifierPath` (string|null) - Path to identifier for external data loaders
  - `validationRules` (ValidationRules) - Validation configuration with built-in and custom rules
  - `options` (FieldConfigOptions) - Typed field options
- Implement abstract methods for field behavior and validation
- Add fluent interface for easy configuration
- Include methods for validation, transformation, and serialization
- Add comprehensive PHPDoc for all methods and properties

#### 1.2 Concrete Field Type Classes
- Implement field type classes extending AbstractFieldConfig:
  - **TextFieldConfig** - For text input fields with pattern validation, length constraints
  - **NumberFieldConfig** - For numeric values with min/max constraints and integer validation
  - **DateFieldConfig** - For date values with format validation and range constraints
  - **DateTimeFieldConfig** - For datetime values with timezone support
  - **EmailFieldConfig** - For email validation with format checking
  - **UrlFieldConfig** - For URL validation with format and protocol checking
  - **CheckboxFieldConfig** - For boolean values (true/false) with strict type checking
  - **SelectFieldConfig** - For dropdowns with predefined options validation
  - **RadioButtonFieldConfig** - For single selection from options (Enum-like)
  - **TextareaFieldConfig** - For multi-line text with optional sanitization
- Each class implements type-specific validation and transformation rules
- Add validation rules specific to each field type (combining built-in and custom rules)
- Implement serialization methods for each field type
- Add comprehensive PHPDoc for all classes and methods

#### 1.3 Type System Integration
- Ensure Type enum is compatible with external field data
- Implement type casting/validation for external data
- Add PHPDoc for type system integration
- Support only strict, non-nullable types (no NULLABLE_* variants)

#### 1.4 FieldDataLoader Implementation
- Create generic data loader interface based on existing FieldDataLoaderInterface
- Implement loader for external data sources (APIs, databases)
- Implement error handling strategies with fallback mechanisms
- Support batching for multiple field loads
- Maintain lazy evaluation through generators/yield

#### 1.5 ValidationRules and FieldConfigOptions Implementation
- Create `ValidationRules` readonly class to handle field validation
  - Contains built-in validation rules based on field type
  - Contains list of custom validation callables
  - Methods to apply validation to field values
  - Support for combining built-in and custom rules
- Create `FieldConfigOptions` readonly class to handle type-safe options
  - Contains typed properties instead of options array
  - Properties like: required, default, transform, etc.
  - Replaces the array-based options approach
  - Follows immutable design pattern

### Phase 2: Validation and Data Processing

#### 2.1 Lazy Validation Service
- Create service for validating field data during access/usage
- Implement lazy validation that only triggers when data is accessed via generators
- Add validation error handling and reporting via error stack
- Support validation transformations (e.g., normalization)
- Implement validation that occurs during data iteration (yield)

#### 2.2 Error Collection and Handling
- Create ErrorStack class to collect validation errors during iteration
- Implement validation method in Filtron core (e.g., `validate()`) that runs through all data
- Return ErrorStack containing all validation errors found during iteration
- If ErrorStack is empty, validation passed; otherwise, return errors for review
- Implement element removal when validation fails - entire item is excluded from results

#### 2.3 Data Processing Integration
- Create data structure for processing fields with both regular and external sources
- Maintain lazy evaluation using generators/yield throughout the pipeline
- Ensure validation and error collection occur during the yield process
- Integrate with existing SPL iterator patterns for optimal memory efficiency

#### 2.4 Integration with Existing Components
- Modify Filtron core to work with configured fields
- Update `where()` methods to handle both regular and external field types
- Ensure filter groups (OR/XOR/AND) work with mixed field types
- Maintain performance characteristics for regular fields

### Phase 3: Fluent API and Core Integration

#### 3.1 Fluent API Implementation
- Add `withFieldConfigs()` method to Filtron
- Implement fluent interface for field configuration
- Create method chaining for easy field definition
- Add validation for field configurations

#### 3.2 Core Integration Points
- Integrate field configuration with filter application
- Modify filter execution to handle external field data
- Update filter group logic to work with configured fields
- Add comprehensive PHPDoc for all new API methods

### Phase 4: Advanced Features and Error Handling

#### 4.1 Pagination Integration
- Add pagination metadata to result sets
- Support pagination with external field data
- Optimize pagination performance
- Include total count and page information

#### 4.2 Error Handling and Debugging
- Implement comprehensive error reporting via ErrorStack
- Add debugging utilities for field configuration
- Create detailed error messages for validation failures
- Add logging for external data loading operations

### Phase 5: Testing

#### 5.1 Test Strategy
- Unit tests for AbstractFieldConfig and concrete classes
- Integration tests for field configuration processing
- Performance tests for external data loading
- Validation and error collection tests

## Technical Specifications

### AbstractFieldConfig Base Class Definition
```
AbstractFieldConfig {
  name: string
  type: Type (enum) - strict, non-nullable types only
  fieldPath: string | null - dot notation path for regular fields (null for external)
  loader: callable | FieldDataLoaderInterface | null - for external fields
  identifierPath: string | null - path to identifier for external data loaders
  validationRules: ValidationRules - built-in and custom validation
  options: FieldConfigOptions - typed field configuration options

  Methods:
  - validate(mixed $value): bool
  - transform(mixed $value): mixed
  - serialize(): array
  - deserialize(array $data): static
  - isExternal(): bool
  - getLoader(): callable | FieldDataLoaderInterface | null
}
```

### FieldConfigOptions Class Definition
```
FieldConfigOptions {
  required: bool - whether the field is required
  default: mixed - default value if field is missing
  transform: callable | null - transformation function for field values

  Methods:
  - withRequired(bool $required): self
  - withDefault(mixed $default): self
  - withTransform(callable $transform): self
}
```

### ValidationRules Class Definition
```
ValidationRules {
  customRules: array<ValidationRule> - array of validation rules (using new ValidationRule class)

  Methods:
  - validate(mixed $value, string $fieldName, Type $type): ValidationResult
  - addRule(callable $validator, string $errorMessage): self
  - merge(ValidationRules $other): self
  - applyTypeValidation(mixed $value, Type $type): ValidationResult (uses Type::validate from existing Type enum)
  - applyCustomRules(mixed $value): ValidationResult
}
```

### ValidationRule Class Definition
```
ValidationRule {
  validator: callable - validation function that returns bool
  errorMessage: string - error message to use if validation fails

  Methods:
  - validate(mixed $value): ValidationResult
}
```

### Built-in Validation Integration
- Uses Type enum for basic type validation (Type::validate method)
- Leverages TypeValidator class for advanced validation methods during refactoring
- Will be refactored to consolidate validation logic into extended Type enum
- Can be extended with additional validation methods if needed

### ValidationResult Class Definition
```
ValidationResult {
  isValid: bool - whether the validation passed
  errors: array<string> - list of validation error messages

  Methods:
  - isValid(): bool
  - getErrors(): array<string>
  - merge(ValidationResult $other): self
}
```

### ValidationResult Static Methods
- success(): ValidationResult - create successful validation result
- failure(string $errorMessage): ValidationResult - create failed validation result with error

### Concrete Field Class Examples
```
TextFieldConfig extends AbstractFieldConfig {
  // Uses parent's FieldConfigOptions and adds specific validation to ValidationRules
  // Additional validation rules: maxLength, minLength, pattern, trim
  // Built-in validation: ensure value is string type using Type::validate
}

NumberFieldConfig extends AbstractFieldConfig {
  // Uses parent's FieldConfigOptions and adds specific validation to ValidationRules
  // Additional validation rules: min, max, step, isInteger, allowDecimals
  // Built-in validation: ensure value is numeric type using Type::validate
}

EmailFieldConfig extends AbstractFieldConfig {
  // Uses parent's FieldConfigOptions and adds specific validation to ValidationRules
  // Additional validation: uses TypeValidator::isEmail for email validation
  // Built-in validation: ensure value is string type using Type::validate
}

UrlFieldConfig extends AbstractFieldConfig {
  // Uses parent's FieldConfigOptions and adds specific validation to ValidationRules
  // Additional validation: uses TypeValidator::isUrl for URL validation
  // Built-in validation: ensure value is string type using Type::validate
}

SelectFieldConfig extends AbstractFieldConfig {
  // Uses parent's FieldConfigOptions and adds specific validation to ValidationRules
  // Additional validation rules: choices, allowMultiple, placeholder
  // Built-in validation: ensure value is in predefined choices using TypeValidator::inArray
}
```

### Validation Integration Examples
```
// Creating a text field with custom validation
$fieldConfig = new TextFieldConfig(
    name: 'title',
    fieldPath: 'post.title',
    type: Type::String,  // Uses existing Type enum
    validationRules: new ValidationRules()  // Type validation applied separately
        ->addRule(fn($value) => is_string($value) && strlen($value) <= 100, 'Title must be a string and not exceed 100 characters'),
    options: new FieldConfigOptions(
        required: true,
        default: 'Untitled',
        transform: fn($value) => trim($value)
    )
);

// Creating an email field leveraging existing TypeValidator
$emailFieldConfig = new EmailFieldConfig(
    name: 'email',
    fieldPath: 'user.email',
    type: Type::String,  // Uses existing Type enum
    validationRules: new ValidationRules()  // Type validation applied separately
        ->addRule(fn($value) => is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL), 'Invalid email format'),
    options: new FieldConfigOptions(
        required: true,
        default: null,
        transform: null
    )
);

// Creating a number field with range validation
$numberFieldConfig = new NumberFieldConfig(
    name: 'price',
    fieldPath: 'product.price',
    type: Type::Float,  // Uses existing Type enum
    validationRules: new ValidationRules()  // Type validation applied separately
        ->addRule(fn($value) => is_numeric($value), 'Price must be a number')
        ->addRule(fn($value) => $value >= 0, 'Price must be non-negative'),
    options: new FieldConfigOptions(
        required: false,
        default: 0.0,
        transform: null
    )
);

// Creating a select field using inArray validation
$selectFieldConfig = new SelectFieldConfig(
    name: 'status',
    fieldPath: 'product.status',
    type: Type::String,  // Uses existing Type enum
    validationRules: new ValidationRules()  // Type validation applied separately
        ->addRule(
            fn($value) => in_array($value, ['active', 'inactive', 'pending']),
            'Status must be one of: active, inactive, pending'
        ),
    options: new FieldConfigOptions(
        required: true,
        default: 'pending',
        transform: null
    )
);
```

### Extended Type Enum Definition
```
enum Type: string {
    // Existing cases
    case Int = 'int';
    case Float = 'float';
    case String = 'string';
    case Bool = 'bool';
    case Array = 'array';

    // New validation-specific cases to be added
    case Email = 'email';
    case Url = 'url';
    case IntWithRange = 'int_with_range';
    case FloatWithRange = 'float_with_range';
    case InArray = 'in_array';

    // Method to validate value and return ValidationResult
    public function validateWithResult(mixed $value): ValidationResult {
        $isValid = $this->validate($value);  // Use existing basic validation
        $errorMessage = $isValid ? '' : $this->getErrorMessage($value);

        return $isValid
            ? ValidationResult::success()
            : ValidationResult::failure($errorMessage);
    }

    // Helper method to get specific error messages
    private function getErrorMessage(mixed $value): string {
        return match($this) {
            self::Email => "Value '$value' is not a valid email address",
            self::Url => "Value '$value' is not a valid URL",
            self::IntWithRange => "Value '$value' is not a valid integer within required range",
            self::FloatWithRange => "Value '$value' is not a valid float within required range",
            self::InArray => "Value '$value' is not in allowed values",
            default => "Value '$value' is not of type {$this->name}"
        };
    }
}
```

### Future Refactoring Considerations
- Consolidate validation logic from TypeValidator into extended Type enum
- Remove TypeValidator class after migrating all validation methods to Type enum
- Extend Type enum with additional validation cases (Email, Url, IntWithRange, etc.)
- Ensure all validation methods in Type enum return ValidationResult instead of bool
- Update ValidationRules to leverage extended Type enum for type validation

### Data Loading Architecture
- Lazy loading for both regular and external data (when field is accessed) using yield/generators
- Batching for multiple external field requests via loadBatch implementation
- Fallback strategies for failed loads with error handling
- Integration with existing ValueExtractor logic for consistent field resolution

### Validation Strategy
- Lazy validation - only when data is accessed/used in filtering operations during yield
- Built-in validation based on field type (from AbstractFieldConfig) with support for custom rules via ValidationRules
- ValidationRules apply multiple validation rules as a pipeline using ValidationRule class
- Type validation is applied separately using Type enum through applyTypeValidation
- Each validation rule returns ValidationResult with possible error messages
- ValidationResults determine if elements pass validation
- Entire invalid elements are removed from the dataset
- ErrorStack collects all validation errors during iteration
- Validation occurs during generator execution (not before)
- FieldConfigOptions control required/default behavior

## Risk Mitigation

### Performance Impact
- Maintain lazy evaluation using generators/yield throughout
- Optimize external data loading with batching via loadBatch
- Ensure validation only occurs when necessary during iteration
- Use SPL iterators for optimal memory efficiency

### Data Integrity
- Implement robust validation mechanisms with type enforcement
- Add comprehensive error handling with ErrorStack collection
- Ensure validation occurs when data is accessed via generators
- Remove entire elements when validation fails (not individual fields)

### Extensibility
- Design abstract base class to support future field types
- Follow SOLID principles for maintainability
- Allow for custom validation rules in each field type

## Success Criteria

1. Field configuration works with both regular and external data sources
2. AbstractFieldConfig supports extensible field types with built-in validation
3. Validation occurs only during data access (lazy loading approach using generators)
4. Entire invalid elements are properly excluded from datasets
5. ErrorStack collects all validation errors during iteration
6. Integration maintains lazy evaluation using generators/yield
7. Performance maintains or improves upon current implementation
8. Fluent API provides intuitive field configuration
9. Integration with existing filter operations seamless
10. PHPDoc documentation is comprehensive

## Next Steps

1. Begin implementation of AbstractFieldConfig base class
2. Implement ValidationRules and ValidationRule classes
3. Implement readonly ValidationResult class
4. Set up testing environment for new components
5. Create concrete implementations for Text and Number field types
6. Implement ErrorStack class for collecting validation errors
7. Validate architectural approach with requirements
8. Plan refactoring of Type enum and TypeValidator class
9. Implement extended Type enum with validation methods returning ValidationResult
10. Update ValidationRules to leverage extended Type enum for type validation
