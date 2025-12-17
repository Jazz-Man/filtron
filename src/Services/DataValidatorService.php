<?php

declare(strict_types=1);

namespace Filtron\Services;

use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\FieldConfig;

/**
 * DataValidatorService
 *
 * Validates data against configured field configurations.
 */
class DataValidatorService
{
    /**
     * @param FieldConfigCollection $fieldConfigs The field configurations to validate against
     */
    public function __construct(
        private FieldConfigCollection $fieldConfigs
    ) {
    }

    /**
     * Validates a single item against the field configurations.
     *
     * @param array<string, mixed> $item The item to validate
     * @return array<string, array<string>> Associative array of field names to arrays of error messages
     */
    public function validateItem(array $item): array
    {
        $errors = [];

        foreach ($this->fieldConfigs as $fieldName => $fieldConfig) {
            $value = $item[$fieldName] ?? null;
            $fieldErrors = $fieldConfig->validate($value);

            if (!empty($fieldErrors)) {
                $errors[$fieldName] = $fieldErrors;
            }
        }

        return $errors;
    }

    /**
     * Validates a collection of items against the field configurations.
     *
     * @param array<array<string, mixed>> $items The collection of items to validate
     * @return array<int, array<string, array<string>>> Array of error collections mapped to each item's index
     */
    public function validateCollection(array $items): array
    {
        $collectionsErrors = [];

        foreach ($items as $index => $item) {
            $collectionsErrors[$index] = $this->validateItem($item);
        }

        return $collectionsErrors;
    }

    /**
     * Get only items that pass validation.
     *
     * @param array<array<string, mixed>> $items The collection of items to filter
     * @return array<array<string, mixed>> Array of items that pass validation
     */
    public function getValidItems(array $items): array
    {
        $validItems = [];

        foreach ($items as $item) {
            if (empty($this->validateItem($item))) {
                $validItems[] = $item;
            }
        }

        return $validItems;
    }

    /**
     * Get only items that fail validation.
     *
     * @param array<array<string, mixed>> $items The collection of items to filter
     * @return array<int, array<string, array<string>>> Array of invalid items with their errors
     */
    public function getInvalidItemsWithErrors(array $items): array
    {
        $invalidItemsWithErrors = [];

        foreach ($items as $index => $item) {
            $itemErrors = $this->validateItem($item);
            if (!empty($itemErrors)) {
                $invalidItemsWithErrors[$index] = $itemErrors;
            }
        }

        return $invalidItemsWithErrors;
    }

    /**
     * Checks if an item is valid based on field configurations.
     *
     * @param array<string, mixed> $item The item to validate
     * @return bool True if item is valid, false otherwise
     */
    public function isItemValid(array $item): bool
    {
        return empty($this->validateItem($item));
    }

    /**
     * Updates the field configurations used by this validator.
     *
     * @param FieldConfigCollection $fieldConfigs The new field configurations
     * @return void
     */
    public function setFieldConfigs(FieldConfigCollection $fieldConfigs): void
    {
        $this->fieldConfigs = $fieldConfigs;
    }

    /**
     * Gets the current field configurations.
     *
     * @return FieldConfigCollection The current field configurations
     */
    public function getFieldConfigs(): FieldConfigCollection
    {
        return $this->fieldConfigs;
    }
}