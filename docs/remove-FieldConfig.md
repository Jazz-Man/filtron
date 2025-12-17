# Plan for Removing FieldConfig-Related Tests

## Overview
This document outlines the plan for removing all tests related to the deprecated `FieldConfig` class from the Filtron codebase, while keeping the core functionality intact for now.

## Current State Analysis
- The `FieldConfig` class (src/FieldConfig.php) is marked as deprecated
- Multiple test files currently test the FieldConfig functionality
- The tests cover various aspects of the FieldConfig class including:
  - Basic functionality and creation
  - External data loading features
  - Batch loading capabilities
  - Integration with other components

## Test Files to Remove or Update

### Direct FieldConfig Tests
1. `tests/Unit/FieldConfigTest.php` - Direct tests for the FieldConfig class
2. `tests/Unit/FieldConfigCreationTest.php` - Tests for FieldConfig creation

### FieldConfig Usage Tests
3. `tests/Unit/FiltronWithFieldConfigsTest.php` - Various FieldConfig usage tests
4. `tests/Unit/FiltronLazyLoadingTest.php` - External field loading tests using FieldConfig
5. `tests/Unit/FiltronFieldConfigIntegrationTest.php` - Integration tests with field configs
6. `tests/Unit/BatchLoadingImplementationTest.php` - Batch loading tests using FieldConfig

### Feature-Specific Tests Using FieldConfig
7. `tests/Integration/BatchLoadingWorkflowTest.php` - Integration test for batch loading with FieldConfig
8. `tests/Integration/MixedFieldScenariosTest.php` - Mixed field scenario tests using FieldConfig
9. `tests/Integration/ExternalDataSourcesIntegrationTest.php` - External data integration tests with FieldConfig
10. `tests/Integration/MixedFieldFilterOptimizationTest.php` - Mixed field filter tests using FieldConfig

### Support Component Tests Using FieldConfig
11. `tests/Support/ValueExtractorFieldConfigTest.php` - Value extractor tests with FieldConfig
12. `tests/Support/ValueExtractorErrorStrategyTest.php` - Error strategy tests using FieldConfig
13. `tests/Support/ValueExtractorTypeValidationTest.php` - Type validation tests with FieldConfig
14. `tests/Support/ValueExtractorBatchLoadingTest.php` - Batch loading tests using FieldConfig

### Method-Specific Tests Using FieldConfig
15. `tests/Methods/MapToDynamicTest.php` - Tests for dynamic mapping with FieldConfig

### Performance Tests Using FieldConfig
16. `tests/Performance/BatchLoadingPerformanceTest.php` - Performance tests with FieldConfig

### Other Test Files
17. `tests/Unit/FieldDataLoaderInterfaceBatchTest.php` - Field config in batch loading
18. `test.php` - Usage in test array config (may need to be updated rather than removed)

## Migration Strategy

### Phase 1: Identify Critical Tests to Convert
1. Determine which tests verify core functionality vs. FieldConfig-specific functionality
2. Focus on preserving the core functionality tests by converting them to use new approach
3. Identify tests that can be safely removed as they specifically test deprecated features

### Phase 2: Update Test Dependencies
1. Update tests that can be converted to use new FieldConfigDto approach
2. Remove or refactor tests that specifically test the deprecated external loading features

### Phase 3: Clean Up
1. Remove test files that are no longer needed
2. Update any remaining references to FieldConfig in tests

## Detailed Steps

### For Unit Tests
1. Remove `tests/Unit/FieldConfigTest.php` and `tests/Unit/FieldConfigCreationTest.php` (direct tests of deprecated class)
2. Update other unit tests to work with new configuration approach if they test core functionality

### For Integration Tests
1. Evaluate each integration test to see if it can be converted to test equivalent functionality with new approach
2. Remove tests that only verify FieldConfig-specific behavior

### For Support Tests
1. Convert `tests/Support/ValueExtractorFieldConfigTest.php` to test ValueExtractor with new approach
2. Update other ValueExtractor tests to reflect new configuration system

### For Other Test Files
1. Update `test.php` to remove FieldConfig usage
2. Consider if other test files need to be updated rather than removed

## Risks and Considerations

1. **Coverage Loss**: Ensure core functionality is still covered by tests after FieldConfig tests are removed
2. **Functionality Verification**: Some tests may verify important functionality that needs to be preserved in new form
3. **Regression Prevention**: Maintain sufficient test coverage to prevent regressions

## Implementation Sequence

1. First, analyze each test file to determine if it can be converted or should be removed
2. Preserve core functionality tests by converting them to new approach
3. Remove tests that only verify deprecated FieldConfig-specific features
4. Update any remaining test references to FieldConfig
5. Run test suite to ensure coverage is maintained

## Success Criteria

- All FieldConfig-specific tests removed or converted
- Core functionality still covered by tests
- Test suite passes after changes
- No reduction in overall test coverage that would impact quality
- All remaining tests use new configuration approach