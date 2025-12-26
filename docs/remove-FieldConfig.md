# Detailed Plan for Removing FieldConfig-Related Tests

## Overview
This document outlines the comprehensive plan for removing all tests related to the deprecated `FieldConfig` class from the Filtron codebase. The `FieldConfig` class has been marked as deprecated and replaced by `FieldConfigDto`, so we need to remove or update all tests that rely on the old class.

## Summary of Changes Made

The following changes have been successfully implemented:

### Removed Files
- `src/FieldConfig.php` - The deprecated FieldConfig class
- `src/Support/FieldDataLoaderContext.php` - Context class for deprecated external loading functionality
- Tests that specifically tested external loading functionality:
  - `tests/Unit/FieldConfigTest.php` - Direct tests for the deprecated FieldConfig class
  - `tests/Unit/FieldConfigCreationTest.php` - Tests for FieldConfig creation methods
  - `tests/Integration/ExternalDataSourcesIntegrationTest.php` - External data sources integration (tested deprecated external loading functionality)
  - `tests/Integration/BatchLoadingWorkflowTest.php` - Batch loading workflow (tested deprecated external loading functionality)
  - `tests/Integration/MixedFieldScenariosTest.php` - Mixed field scenarios (tested deprecated external loading functionality)
  - `tests/Integration/MixedFieldFilterOptimizationTest.php` - Filter optimization (tested deprecated external loading functionality)
  - `tests/Unit/BatchLoadingImplementationTest.php` - Batch loading implementation (tested deprecated external loading functionality)
  - `tests/Support/ValueExtractorBatchLoadingTest.php` - Batch loading tests (tested deprecated external loading functionality)
  - `tests/Performance/BatchLoadingPerformanceTest.php` - Performance tests for batch loading (tested deprecated external loading functionality)
  - `tests/MockData/Realistic/RealisticMockLoadersTest.php` - Realistic mock loader tests (tested deprecated external loading functionality)
  - `tests/MockData/Simple/SimpleMockLoadersTest.php` - Simple mock loader tests (tested deprecated external loading functionality)
  - `tests/Unit/FieldDataLoaderInterfaceBatchTest.php` - Interface batch tests (tested deprecated external loading functionality)
  - `tests/Unit/FieldDataLoaderInterfaceExamplesTest.php` - Interface examples (tested deprecated external loading functionality)
  - `tests/Unit/FieldDataLoaderInterfaceTest.php` - Interface tests (tested deprecated external loading functionality)
  - `tests/Support/ValueExtractorTypeValidationTest.php` - Type validation with old FieldConfig (tested deprecated functionality)
  - `tests/Support/ValueExtractorErrorStrategyTest.php` - Error strategy tests (tested deprecated external loading functionality)

### Updated Files
- `src/Support/ValueExtractor.php` - Updated to work only with FieldConfigDto and removed external loading functionality
- `src/Collections/FieldConfigCollection.php` - Updated to only accept FieldConfigDto objects
- `src/Serializer/DeserializerData.php` - Updated to work with FieldConfigDto
- `src/Serializer/ArrayDeserializer.php` - Updated with correct typing for FieldConfigDto
- `src/Serializer/ObjectDeserializer.php` - Updated with correct typing for FieldConfigDto
- `src/Support/FilterGroupBuilder.php` - Updated to use FieldConfigDto
- `test.php` - Updated to use FieldConfigDto instead of FieldConfig
- `tests/Unit/FiltronWithFieldConfigsTest.php` - Updated to work with FieldConfigCollection containing FieldConfigDto objects
- `tests/Unit/FiltronFieldConfigIntegrationTest.php` - Updated to use FieldConfigDto
- `tests/Methods/MapToDynamicTest.php` - Updated to work with FieldConfigDto
- `tests/Support/ValueExtractorFieldConfigTest.php` - Updated to work with FieldConfigDto
- Several other test files were updated to work with the new architecture

### Key Architecture Changes
1. Removed external data loading functionality (loaders, batch loading, etc.)
2. Updated ValueExtractor to only support basic field extraction without loaders
3. Updated all internal references to work with FieldConfigDto only
4. Simplified the configuration system to focus on validation and type casting rather than external data loading

## Complete List of Test Files Using FieldConfig

### Direct FieldConfig Tests
1. `tests/Unit/FieldConfigTest.php` - Direct tests for the FieldConfig class
2. `tests/Unit/FieldConfigCreationTest.php` - Tests for FieldConfig creation methods

### Unit Tests Using FieldConfig
3. `tests/Unit/FiltronWithFieldConfigsTest.php` - Tests for withFieldConfigs method using FieldConfig
4. `tests/Unit/FiltronLazyLoadingTest.php` - Tests for lazy loading functionality using FieldConfig
5. `tests/Unit/FiltronFieldConfigIntegrationTest.php` - Integration tests with field configs
6. `tests/Unit/BatchLoadingImplementationTest.php` - Batch loading implementation tests using FieldConfig
7. `tests/Unit/FieldDataLoaderInterfaceBatchTest.php` - Batch loading tests with FieldConfig

### Integration Tests Using FieldConfig
8. `tests/Integration/BatchLoadingWorkflowTest.php` - Integration test for batch loading workflow with FieldConfig
9. `tests/Integration/MixedFieldScenariosTest.php` - Mixed field scenarios using FieldConfig
10. `tests/Integration/ExternalDataSourcesIntegrationTest.php` - External data sources integration with FieldConfig
11. `tests/Integration/MixedFieldFilterOptimizationTest.php` - Filter optimization tests using FieldConfig
12. `tests/Integration/FieldConfigSystemIntegrationTest.php` - Integration tests for the FieldConfig system (Note: This file uses FieldConfigDto, not FieldConfig)

### Support Tests Using FieldConfig
13. `tests/Support/ValueExtractorFieldConfigTest.php` - Value extractor functionality with FieldConfig
14. `tests/Support/ValueExtractorErrorStrategyTest.php` - Error strategy tests using FieldConfig
15. `tests/Support/ValueExtractorTypeValidationTest.php` - Type validation tests with FieldConfig
16. `tests/Support/ValueExtractorBatchLoadingTest.php` - Batch loading tests using FieldConfig
17. `tests/Support/ValueExtractorBackwardCompatibilityTest.php` - Backward compatibility tests with FieldConfig

### Method-Specific Tests Using FieldConfig
18. `tests/Methods/MapToDynamicTest.php` - Tests for mapToDynamic method using FieldConfig

### Performance Tests Using FieldConfig
19. `tests/Performance/BatchLoadingPerformanceTest.php` - Performance tests for batch loading with FieldConfig
20. `tests/Performance/FieldConfigPerformanceTest.php` - Performance tests specifically for FieldConfig system (Note: This file uses FieldConfigDto, not FieldConfig)

### Mock Data Tests Using FieldConfig
21. `tests/MockData/Realistic/RealisticMockLoadersTest.php` - Realistic mock loader tests with FieldConfig
22. `tests/MockData/Simple/SimpleMockLoadersTest.php` - Simple mock loader tests with FieldConfig

### Other Files Using FieldConfig
23. `test.php` - Main test file using FieldConfig
24. `src/Serializer/ArrayDeserializer.php` - Array deserializer using FieldConfig
25. `src/Serializer/ObjectDeserializer.php` - Object deserializer using FieldConfig
26. `src/Serializer/DeserializerData.php` - Deserializer data using FieldConfig
27. `src/Support/FieldDataLoaderContext.php` - Field data loader context using FieldConfig
28. `src/Support/FilterGroupBuilder.php` - Filter group builder using FieldConfig
29. `src/Support/ValueExtractor.php` - Value extractor using FieldConfig
30. `src/Collections/FieldConfigCollection.php` - Field configuration collection using FieldConfig

## Categorization and Action Plan

### Remove Completely (Deprecated Functionality Tests)
These files test the deprecated FieldConfig class and its functionality directly:
- `tests/Unit/FieldConfigTest.php` - Remove completely
- `tests/Unit/FieldConfigCreationTest.php` - Remove completely

### Convert to Use FieldConfigDto (Core Functionality Tests)
These files test core functionality but use the deprecated FieldConfig - convert to use FieldConfigDto:
- `tests/Unit/FiltronWithFieldConfigsTest.php` - Convert FieldConfig usages to FieldConfigDto
- `tests/Unit/FiltronLazyLoadingTest.php` - Convert FieldConfig usages to FieldConfigDto
- `tests/Unit/FiltronFieldConfigIntegrationTest.php` - Convert FieldConfig usages to FieldConfigDto
- `tests/Unit/BatchLoadingImplementationTest.php` - Convert FieldConfig usages to FieldConfigDto
- `tests/Unit/FieldDataLoaderInterfaceBatchTest.php` - Convert FieldConfig usages to FieldConfigDto

### Convert Integration Tests
- `tests/Integration/BatchLoadingWorkflowTest.php` - Convert FieldConfig usages to FieldConfigDto
- `tests/Integration/MixedFieldScenariosTest.php` - Convert FieldConfig usages to FieldConfigDto
- `tests/Integration/ExternalDataSourcesIntegrationTest.php` - Convert FieldConfig usages to FieldConfigDto
- `tests/Integration/MixedFieldFilterOptimizationTest.php` - Convert FieldConfig usages to FieldConfigDto

### Convert Support Tests
- `tests/Support/ValueExtractorFieldConfigTest.php` - Convert FieldConfig usages to FieldConfigDto
- `tests/Support/ValueExtractorErrorStrategyTest.php` - Convert FieldConfig usages to FieldConfigDto
- `tests/Support/ValueExtractorTypeValidationTest.php` - Convert FieldConfig usages to FieldConfigDto
- `tests/Support/ValueExtractorBatchLoadingTest.php` - Convert FieldConfig usages to FieldConfigDto
- `tests/Support/ValueExtractorBackwardCompatibilityTest.php` - Convert FieldConfig usages to FieldConfigDto

### Convert Method Tests
- `tests/Methods/MapToDynamicTest.php` - Convert FieldConfig usages to FieldConfigDto

### Convert Performance Tests
- `tests/Performance/BatchLoadingPerformanceTest.php` - Convert FieldConfig usages to FieldConfigDto

### Convert Mock Tests
- `tests/MockData/Realistic/RealisticMockLoadersTest.php` - Convert FieldConfig usages to FieldConfigDto
- `tests/MockData/Simple/SimpleMockLoadersTest.php` - Convert FieldConfig usages to FieldConfigDto

### Update Other Files
- `test.php` - Update to use FieldConfigDto instead of FieldConfig
- Update source files that reference FieldConfig to use FieldConfigDto

## Detailed Implementation Steps

### Phase 1: Preparation and Analysis
1. Analyze each test file to understand what specific functionality is being tested
2. Identify which tests verify core functionality versus deprecated FieldConfig-specific behavior
3. Make a backup of the current state before making changes

### Phase 2: Update Source Files
1. Update `src/Serializer/ArrayDeserializer.php` to use FieldConfigDto instead of FieldConfig
2. Update `src/Serializer/ObjectDeserializer.php` to use FieldConfigDto instead of FieldConfig
3. Update `src/Serializer/DeserializerData.php` to use FieldConfigDto instead of FieldConfig
4. Update `src/Support/FieldDataLoaderContext.php` to use FieldConfigDto instead of FieldConfig
5. Update `src/Support/FilterGroupBuilder.php` to use FieldConfigDto instead of FieldConfig
6. Update `src/Support/ValueExtractor.php` to use FieldConfigDto instead of FieldConfig
7. Update `src/Collections/FieldConfigCollection.php` to use FieldConfigDto instead of FieldConfig

### Phase 3: Update Test Files with Core Functionality
1. Update `tests/Unit/FiltronWithFieldConfigsTest.php` to use FieldConfigDto
2. Update `tests/Unit/FiltronLazyLoadingTest.php` to use FieldConfigDto
3. Update `tests/Unit/FiltronFieldConfigIntegrationTest.php` to use FieldConfigDto
4. Update `tests/Unit/BatchLoadingImplementationTest.php` to use FieldConfigDto
5. Update `tests/Unit/FieldDataLoaderInterfaceBatchTest.php` to use FieldConfigDto

### Phase 4: Update Integration Tests
1. Update `tests/Integration/BatchLoadingWorkflowTest.php` to use FieldConfigDto
2. Update `tests/Integration/MixedFieldScenariosTest.php` to use FieldConfigDto
3. Update `tests/Integration/ExternalDataSourcesIntegrationTest.php` to use FieldConfigDto
4. Update `tests/Integration/MixedFieldFilterOptimizationTest.php` to use FieldConfigDto

### Phase 5: Update Support Tests
1. Update `tests/Support/ValueExtractorFieldConfigTest.php` to use FieldConfigDto
2. Update `tests/Support/ValueExtractorErrorStrategyTest.php` to use FieldConfigDto
3. Update `tests/Support/ValueExtractorTypeValidationTest.php` to use FieldConfigDto
4. Update `tests/Support/ValueExtractorBatchLoadingTest.php` to use FieldConfigDto
5. Update `tests/Support/ValueExtractorBackwardCompatibilityTest.php` to use FieldConfigDto

### Phase 6: Update Method and Performance Tests
1. Update `tests/Methods/MapToDynamicTest.php` to use FieldConfigDto
2. Update `tests/Performance/BatchLoadingPerformanceTest.php` to use FieldConfigDto

### Phase 7: Update Mock Tests and Utility Files
1. Update `tests/MockData/Realistic/RealisticMockLoadersTest.php` to use FieldConfigDto
2. Update `tests/MockData/Simple/SimpleMockLoadersTest.php` to use FieldConfigDto
3. Update `test.php` to use FieldConfigDto

### Phase 8: Remove Purely Deprecated Test Files
1. Remove `tests/Unit/FieldConfigTest.php`
2. Remove `tests/Unit/FieldConfigCreationTest.php`

### Phase 9: Verification and Testing
1. Run the test suite to ensure all changes work correctly
2. Verify that core functionality remains intact
3. Check that no functionality is lost in the conversion process
4. Update any additional test files that may fail due to the changes

## Risks and Mitigation Strategies

### Risk: Loss of Test Coverage
- **Mitigation**: Carefully analyze each test to determine if it tests core functionality that should be preserved with the new FieldConfigDto
- **Action**: For each test that verifies core functionality, ensure the conversion maintains that coverage

### Risk: Breaking Existing Functionality
- **Mitigation**: Run the complete test suite after each phase to catch regressions early
- **Action**: Maintain backward compatibility where possible during transition

### Risk: Complex Conversions
- **Mitigation**: Some conversions might be complex due to differences between FieldConfig and FieldConfigDto
- **Action**: Thoroughly understand both classes before attempting conversions

### Risk: Performance Implications
- **Mitigation**: Monitor performance tests to ensure FieldConfigDto doesn't introduce performance issues
- **Action**: Compare performance before and after the conversion

## Success Criteria

1. All deprecated FieldConfig usages in tests are removed or converted to FieldConfigDto
2. Core functionality remains fully tested and operational
3. Test suite passes completely after all changes are made
4. Codebase no longer has references to the deprecated FieldConfig class
5. All new references use FieldConfigDto instead of FieldConfig
6. No functionality is lost during the conversion process
7. Performance remains consistent or improves compared to the old implementation

## Post-Implementation Steps

1. Remove the deprecated FieldConfig class entirely from the codebase once all references are updated
2. Update documentation to reflect the removal of FieldConfig and the use of FieldConfigDto
3. Update any examples or tutorials that might reference the deprecated class
4. Consider refactoring the FieldConfigCollection class to work exclusively with FieldConfigDto