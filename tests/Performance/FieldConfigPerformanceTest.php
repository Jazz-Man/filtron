<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;
use Filtron\Services\DataValidatorService;

// Performance test for the FieldConfig system with large data collections

echo "Starting FieldConfig system performance tests...\n";

// Test 1: Performance with large number of field configurations
$fieldConfigs = new FieldConfigCollection();
for ($i = 0; $i < 100; $i++) {
    $fieldConfigs->add(new FieldConfigDto(
        name: "field_$i",
        type: TypeEnum::String,
        required: true,
        isNullable: false
    ));
}

$validator = new DataValidatorService($fieldConfigs);

// Test 2: Performance validation of 10,000 records
$largeDataSet = [];
for ($i = 0; $i < 10000; $i++) {
    $record = [];
    for ($j = 0; $j < 100; $j++) {
        $record["field_$j"] = "value_$i"."_$j";
    }
    $largeDataSet[] = $record;
}

echo "Validating " . count($largeDataSet) . " records with " . $fieldConfigs->count() . " fields each...\n";

// Record execution time for validation
$start = microtime(true);
$validationResults = $validator->validateCollection($largeDataSet);
$end = microtime(true);
$timeFor10kRecords = $end - $start;

echo "Validation of 10,000 records with 100 fields each took: {$timeFor10kRecords} seconds\n";
// Count invalid records (those with non-empty error arrays)
$invalidCount = 0;
foreach ($validationResults as $result) {
    if (!empty($result)) {
        $invalidCount++;
    }
}
echo "Number of invalid records: $invalidCount\n";

// Test 3: Memory usage validation
echo "Peak memory usage: " . memory_get_peak_usage(true) . " bytes (" . number_format(memory_get_peak_usage(true) / 1024 / 1024, 2) . " MB)\n";

// Test 4: Validation with custom validation functions
$customFieldConfigs = new FieldConfigCollection();
$customFieldConfigs->add(new FieldConfigDto(
    name: 'email',
    type: TypeEnum::String,
    required: true,
    isNullable: false,
    validator: fn($value) => str_contains($value, '@') && str_contains($value, '.')
));
$customValidator = new DataValidatorService($customFieldConfigs);

$emails = [];
for ($i = 0; $i < 10000; $i++) {
    $emails[] = ['email' => "user$i@example.com"];
}

$start = microtime(true);
$customValidationResults = $customValidator->validateCollection($emails);
$end = microtime(true);
$timeForCustomValidation = $end - $start;

echo "Custom validation of 10,000 email records took: {$timeForCustomValidation} seconds\n";

// Test 5: Performance with mixed validation rules (required, nullable, type validation, custom)
$mixedFieldConfigs = new FieldConfigCollection();
$mixedFieldConfigs->add(new FieldConfigDto(
    name: 'id',
    type: TypeEnum::Int,
    required: true,
    isNullable: false
));
$mixedFieldConfigs->add(new FieldConfigDto(
    name: 'name',
    type: TypeEnum::String,
    required: true,
    isNullable: false
));
$mixedFieldConfigs->add(new FieldConfigDto(
    name: 'email',
    type: TypeEnum::String,
    required: false,
    isNullable: true,
    validator: fn($value) => str_contains($value, '@') && str_contains($value, '.')
));
$mixedFieldConfigs->add(new FieldConfigDto(
    name: 'age',
    type: TypeEnum::Int,
    required: false,
    isNullable: true
));

$mixedValidator = new DataValidatorService($mixedFieldConfigs);

$mixedData = [];
for ($i = 0; $i < 5000; $i++) {
    $mixedData[] = [
        'id' => $i,
        'name' => "User $i",
        'email' => $i % 2 === 0 ? "user$i@example.com" : null,
        'age' => $i % 3 === 0 ? $i % 100 : null
    ];
}

$start = microtime(true);
$mixedValidationResults = $mixedValidator->validateCollection($mixedData);
$end = microtime(true);
$timeForMixedValidation = $end - $start;

echo "Mixed validation of 5,000 records with 4 fields (mixed rules) took: {$timeForMixedValidation} seconds\n";

echo "Performance tests completed successfully!\n";