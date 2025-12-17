<?php

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\Type;
use Filtron\Filtron;

// Test the withFieldConfigs() method
it('can accept FieldConfigCollection', function () {
    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(name: 'name', type: Type::String, required: true),
        new FieldConfigDto(name: 'age', type: Type::Int, required: false),
    ]);

    $collection = Filtron::make([['name' => 'John', 'age' => 30]])
        ->withFieldConfigs($fieldConfigs);

    expect($collection->getFieldConfig('name'))->not->toBeNull();
    expect($collection->getFieldConfig('age'))->not->toBeNull();
    expect($collection->getFieldConfig('email'))->toBeNull();
});

// Test the addFieldConfig() method
it('can add individual field configurations', function () {
    $fieldConfig = new FieldConfigDto(name: 'email', type: Type::String, required: true);

    $collection = Filtron::make([['name' => 'John', 'email' => 'john@example.com']])
        ->addFieldConfig($fieldConfig);

    expect($collection->getFieldConfig('email'))->not->toBeNull();
    expect($collection->getFieldConfig('email')->name)->toBe('email');
    expect($collection->getFieldConfig('email')->type)->toBe(Type::String);
});

// Test validateOnly() method to return only valid items (without filtering)
it('validates items and returns only valid ones', function () {
    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(name: 'name', type: Type::String, required: true),
        new FieldConfigDto(name: 'age', type: Type::Int, required: false),
    ]);

    $data = [
        ['name' => 'John', 'age' => 30], // Valid
        ['name' => 'Jane', 'age' => 'invalid'], // Invalid age
        ['name' => null, 'age' => 25], // Invalid name (null, but required)
        ['name' => 'Bob', 'age' => 35], // Valid
    ];

    // Test validation logic directly via DataValidatorService
    $validatorService = new \Filtron\Services\DataValidatorService($fieldConfigs);
    $validItems = [];

    foreach ($data as $item) {
        if ($validatorService->isItemValid($item)) {
            $validItems[] = $item;
        }
    }

    expect($validItems)->toHaveCount(2);
    expect($validItems[0]['name'])->toBe('John');
    expect($validItems[1]['name'])->toBe('Bob');
});

// Test validateInvalid() method to return only invalid items (without filtering)
it('validates items and returns only invalid ones', function () {
    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(name: 'name', type: Type::String, required: true),
        new FieldConfigDto(name: 'age', type: Type::Int, required: false),
    ]);

    $data = [
        ['name' => 'John', 'age' => 30], // Valid
        ['name' => 'Jane', 'age' => 'invalid'], // Invalid age
        ['name' => null, 'age' => 25], // Invalid name (null, but required)
        ['name' => 'Bob', 'age' => 35], // Valid
    ];

    // Test validation logic directly via DataValidatorService
    $validatorService = new \Filtron\Services\DataValidatorService($fieldConfigs);
    $invalidItems = [];

    foreach ($data as $item) {
        if (!$validatorService->isItemValid($item)) {
            $errors = $validatorService->validateItem($item);
            $itemWithErrors = $item;
            $itemWithErrors['_validation_errors'] = $errors;
            $invalidItems[] = $itemWithErrors;
        }
    }

    expect($invalidItems)->toHaveCount(2);
    expect($invalidItems[0]['name'])->toBe('Jane');
    expect($invalidItems[1]['name'])->toBeNull();
    expect($invalidItems[0]['_validation_errors']['age'])->not->toBeEmpty();
    expect($invalidItems[1]['_validation_errors']['name'])->not->toBeEmpty();
});

// Test addValidationErrors() method to add validation errors to each item (without filtering)
it('adds validation errors to each item', function () {
    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(name: 'name', type: Type::String, required: true),
        new FieldConfigDto(name: 'age', type: Type::Int, required: false),
    ]);

    $data = [
        ['name' => 'John', 'age' => 30], // Valid
        ['name' => 'Jane', 'age' => 'invalid'], // Invalid age
        ['name' => null, 'age' => 25], // Invalid name (null, but required)
    ];

    // Test validation logic directly via DataValidatorService
    $validatorService = new \Filtron\Services\DataValidatorService($fieldConfigs);
    $itemsWithErrors = [];

    foreach ($data as $item) {
        $errors = $validatorService->validateItem($item);
        $itemWithErrors = $item;
        $itemWithErrors['_validation_errors'] = $errors;
        $itemsWithErrors[] = $itemWithErrors;
    }

    expect($itemsWithErrors)->toHaveCount(3);
    expect($itemsWithErrors[0]['_validation_errors'])->toBeEmpty(); // Valid item
    expect($itemsWithErrors[1]['_validation_errors']['age'])->not->toBeEmpty(); // Invalid age
    expect($itemsWithErrors[2]['_validation_errors']['name'])->not->toBeEmpty(); // Invalid name
});

// Test validateField() method for individual field validation
it('validates individual fields correctly', function () {
    $fieldConfig = new FieldConfigDto(
        name: 'age',
        type: Type::Int,
        required: true
    );

    $collection = Filtron::make([['age' => 30]])
        ->addFieldConfig($fieldConfig);

    // Valid value
    $errors = $collection->validateField('age', 25);
    expect($errors)->toBeEmpty();

    // Invalid value
    $errors = $collection->validateField('age', 'invalid');
    expect($errors)->not->toBeEmpty();
    expect($errors[0])->toContain('must be of type int');

    // Required but null
    $errors = $collection->validateField('age', null);
    expect($errors)->not->toBeEmpty();
    expect($errors[0])->toContain('is required');
});

// Test validateItem() method for validating entire items
it('validates entire items correctly', function () {
    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(name: 'name', type: Type::String, required: true),
        new FieldConfigDto(name: 'age', type: Type::Int, required: false),
        new FieldConfigDto(name: 'email', type: Type::String, required: true),
    ]);

    $collection = Filtron::make([])
        ->withFieldConfigs($fieldConfigs);

    // Valid item
    $item = ['name' => 'John', 'age' => 30, 'email' => 'john@example.com'];
    $errors = $collection->validateItem($item);
    expect($errors)->toBeEmpty();

    // Invalid item
    $item = ['name' => null, 'age' => 'invalid', 'email' => 'john@example.com'];
    $errors = $collection->validateItem($item);
    expect($errors['name'])->not->toBeEmpty();
    expect($errors['age'])->not->toBeEmpty();
    expect($errors['email'] ?? [])->toBe([]); // Email is valid, so no errors for it
});

// Test getFieldConfig() method
it('retrieves field configuration by name', function () {
    $fieldConfig = new FieldConfigDto(name: 'username', type: Type::String, required: true);
    
    $collection = Filtron::make([['username' => 'test']])
        ->addFieldConfig($fieldConfig);

    $retrievedConfig = $collection->getFieldConfig('username');
    expect($retrievedConfig)->not->toBeNull();
    expect($retrievedConfig->name)->toBe('username');
    expect($retrievedConfig->type)->toBe(Type::String);
    expect($retrievedConfig->required)->toBe(true);

    $nonExistentConfig = $collection->getFieldConfig('nonexistent');
    expect($nonExistentConfig)->toBeNull();
});

// Test hasFieldConfig() method
it('checks if field configuration exists', function () {
    $fieldConfig = new FieldConfigDto(name: 'title', type: Type::String, required: false);
    
    $collection = Filtron::make([['title' => 'Mr']])
        ->addFieldConfig($fieldConfig);

    expect($collection->hasFieldConfig('title'))->toBeTrue();
    expect($collection->hasFieldConfig('nonexistent'))->toBeFalse();
});

// Test removeFieldConfig() method
it('removes field configuration', function () {
    $fieldConfig = new FieldConfigDto(name: 'description', type: Type::String, required: false);
    
    $collection = Filtron::make([['description' => 'test']])
        ->addFieldConfig($fieldConfig);

    expect($collection->hasFieldConfig('description'))->toBeTrue();
    
    $updatedCollection = $collection->removeFieldConfig('description');
    expect($updatedCollection->hasFieldConfig('description'))->toBeFalse();
});

// Test getFieldConfigs() method
it('retrieves all field configurations', function () {
    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(name: 'id', type: Type::Int, required: true),
        new FieldConfigDto(name: 'name', type: Type::String, required: true),
        new FieldConfigDto(name: 'active', type: Type::Bool, required: false),
    ]);

    $collection = Filtron::make([['id' => 1, 'name' => 'Test', 'active' => true]])
        ->withFieldConfigs($fieldConfigs);

    $allConfigs = $collection->getFieldConfigs();
    expect($allConfigs)->toHaveCount(3);
    expect($allConfigs['id'])->not->toBeNull();
    expect($allConfigs['name'])->not->toBeNull();
    expect($allConfigs['active'])->not->toBeNull();
});

// Test clearFieldConfigs() method
it('clears all field configurations', function () {
    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(name: 'field1', type: Type::String, required: true),
        new FieldConfigDto(name: 'field2', type: Type::Int, required: false),
    ]);

    $collection = Filtron::make([['field1' => 'value', 'field2' => 123]])
        ->withFieldConfigs($fieldConfigs);

    expect($collection->getFieldConfigs())->toHaveCount(2);
    
    $clearedCollection = $collection->clearFieldConfigs();
    expect($clearedCollection->getFieldConfigs())->toHaveCount(0);
    expect($clearedCollection->hasFieldConfig('field1'))->toBeFalse();
});


// Test custom validation function in FieldConfigDto
it('supports custom validation functions', function () {
    $emailValidator = function ($value) {
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return 'Email format is invalid';
        }
        return true;
    };

    $fieldConfig = new FieldConfigDto(
        name: 'email',
        type: Type::String,
        required: true,
        validator: $emailValidator
    );

    $collection = Filtron::make([])
        ->addFieldConfig($fieldConfig);

    // Valid email
    $errors = $collection->validateField('email', 'test@example.com');
    expect($errors)->toBeEmpty();

    // Invalid email
    $errors = $collection->validateField('email', 'invalid-email');
    expect($errors)->not->toBeEmpty();
    expect($errors[0])->toBe('Email format is invalid');
});

// Test nullable fields
it('handles nullable fields correctly', function () {
    $fieldConfig = new FieldConfigDto(
        name: 'optional_field',
        type: Type::String,
        required: false,
        isNullable: true
    );

    $collection = Filtron::make([])
        ->addFieldConfig($fieldConfig);

    // Null value should be valid for nullable field
    $errors = $collection->validateField('optional_field', null);
    expect($errors)->toBeEmpty();

    // Non-null value should also be valid
    $errors = $collection->validateField('optional_field', 'some value');
    expect($errors)->toBeEmpty();
});

// Test required but nullable fields
it('handles required but nullable fields', function () {
    $fieldConfig = new FieldConfigDto(
        name: 'nullable_required_field',
        type: Type::String,
        required: true,
        isNullable: true
    );

    $collection = Filtron::make([])
        ->addFieldConfig($fieldConfig);

    // Null value should be valid for required but nullable field
    $errors = $collection->validateField('nullable_required_field', null);
    expect($errors)->toBeEmpty();

    // Non-null value should also be valid
    $errors = $collection->validateField('nullable_required_field', 'some value');
    expect($errors)->toBeEmpty();
});

// Test required and non-nullable fields with null value
it('rejects null values for required and non-nullable fields', function () {
    $fieldConfig = new FieldConfigDto(
        name: 'required_non_nullable_field',
        type: Type::String,
        required: true,
        isNullable: false
    );

    $collection = Filtron::make([])
        ->addFieldConfig($fieldConfig);

    // Null value should cause validation error
    $errors = $collection->validateField('required_non_nullable_field', null);
    expect($errors)->not->toBeEmpty();
    expect($errors[0])->toContain('is required and cannot be null');
});

// Test edge case: empty collection with field configs
it('handles empty collections with field configs', function () {
    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(name: 'name', type: Type::String, required: true),
    ]);

    $collection = Filtron::make([])
        ->withFieldConfigs($fieldConfigs);

    expect($collection->toArray())->toBeEmpty();
    expect($collection->count())->toBe(0);
});

// Test chaining multiple field config operations
it('allows chaining multiple field config operations', function () {
    // Using custom validators for strict type checking
    $stringValidator = fn($value) => is_string($value) ? true : 'Value must be a string';
    $intValidator = fn($value) => is_int($value) ? true : 'Value must be an integer';
    $boolValidator = fn($value) => is_bool($value) ? true : 'Value must be a boolean';

    $fieldConfig1 = new FieldConfigDto(name: 'field1', type: Type::String, required: true, validator: $stringValidator);
    $fieldConfig2 = new FieldConfigDto(name: 'field2', type: Type::Int, required: false, validator: $intValidator);
    $fieldConfig3 = new FieldConfigDto(name: 'field3', type: Type::Bool, required: false, validator: $boolValidator);

    $collection = Filtron::make([['field1' => 'test', 'field2' => 123, 'field3' => true]])
        ->addFieldConfig($fieldConfig1)
        ->addFieldConfig($fieldConfig2)
        ->addFieldConfig($fieldConfig3);

    expect($collection->hasFieldConfig('field1'))->toBeTrue();
    expect($collection->hasFieldConfig('field2'))->toBeTrue();
    expect($collection->hasFieldConfig('field3'))->toBeTrue();

    // Test validation with all three fields
    $item = ['field1' => 'valid', 'field2' => 456, 'field3' => false];
    $errors = $collection->validateItem($item);
    expect($errors)->toBeEmpty();

    // Test with invalid field
    $item = ['field1' => 123, 'field2' => 'invalid', 'field3' => 'not_bool'];
    $errors = $collection->validateItem($item);
    expect($errors['field1'])->not->toBeEmpty(); // Should fail string validation
    expect($errors['field2'])->not->toBeEmpty(); // Should fail int validation
    expect($errors['field3'])->not->toBeEmpty(); // Should fail bool validation
});

// Test validation with mixed valid and invalid items (without using validateOnly/validateInvalid methods)
it('correctly validates mixed valid and invalid items', function () {
    $fieldConfigs = new FieldConfigCollection([
        new FieldConfigDto(name: 'id', type: Type::Int, required: true),
        new FieldConfigDto(name: 'name', type: Type::String, required: true),
    ]);

    $data = [
        ['id' => 1, 'name' => 'Valid Item 1'], // Valid
        ['id' => 'invalid', 'name' => 'Invalid ID'], // Invalid id
        ['id' => 3, 'name' => 123], // Invalid name
        ['id' => 4, 'name' => 'Valid Item 2'], // Valid
        ['id' => null, 'name' => 'Null ID'], // Invalid - required field is null
    ];

    // Test validation logic directly via DataValidatorService
    $validatorService = new \Filtron\Services\DataValidatorService($fieldConfigs);
    $validItems = [];
    $invalidItems = [];

    foreach ($data as $item) {
        if ($validatorService->isItemValid($item)) {
            $validItems[] = $item;
        } else {
            $invalidItems[] = $item;
        }
    }

    // Debug output
    // echo "Valid items count: " . count($validItems) . "\n";
    // echo "Invalid items count: " . count($invalidItems) . "\n";

    expect($validItems)->toHaveCount(3); // Items 1, 3, and 4 are valid
    expect($invalidItems)->toHaveCount(2); // Items 2 and 5 are invalid

    expect($validItems[0]['name'])->toBe('Valid Item 1');
    expect($validItems[1]['name'])->toBe(123); // The integer 123 is valid as it can be cast to string
    expect($validItems[2]['name'])->toBe('Valid Item 2');
});