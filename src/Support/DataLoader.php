<?php

declare( strict_types=1 );

namespace Filtron\Support;

use Filtron\Dto\FieldConfigDto;
use JetBrains\PhpStorm\Deprecated;

#[Deprecated( 'This is just an MVP or POC concept; it is not certain that we will use this class in this particular implementation. A separate data loading and validation class as suggested by Jan' )]
class DataLoader {

    private array $fieldConfigs = [];
    private array $data = [];
    private array $errors = [];

    /**
     * Add a field configuration with a callable to extract/transform the field value.
     *
     * @param FieldConfigDto $fieldConfig The field configuration
     * @param callable       $callable    The callable to extract/transform the field value
     *
     * @return self For method chaining
     */
    public function addField( FieldConfigDto $fieldConfig, callable $callable ): self {
        $this->fieldConfigs[$fieldConfig->name] = [
            'config' => $fieldConfig,
            'callable' => $callable,
        ];

        return $this;
    }

    /**
     * Add raw data to process through the field configurations.
     *
     * @param mixed  $object    The raw data object to process
     * @param string $entityKey Optional key to store the original entity (default: '__entity')
     *
     * @return self For method chaining
     */
    public function addData( mixed $object, string $entityKey = '__entity' ): self {
        // Process each field configuration for this object
        $result = [];
        $objectErrors = [];

        foreach ( $this->fieldConfigs as $fieldName => $fieldData ) {
            $fieldConfig = $fieldData['config'];
            $callable = $fieldData['callable'];

            // Call the callable with the object and field config to get the value
            $value = $callable( $object, $fieldConfig );

            // Validate the value using the field config's validation
            $fieldErrors = $fieldConfig->validate( $value );

            if ( ! empty( $fieldErrors ) ) {
                $objectErrors[$fieldConfig->name] = $fieldErrors;
            } else {
                $result[$fieldConfig->name] = $value;
            }
        }

        if ( ! empty( $objectErrors ) ) {
            // Store errors for this data item
            $this->errors[] = $objectErrors;
        } else {
            // Add the processed data item to our collection
            $result[$entityKey] = $object;
            $this->data[] = $result;
        }

        return $this;
    }

    /**
     * Validates all data against the configured field configurations.
     *
     * @return bool True if all data items are valid, false otherwise
     */
    public function validate(): bool {
        return empty( $this->errors );
    }

    /**
     * Get the processed and validated data.
     *
     * @return array The processed data ready for use with Filtron
     */
    public function getData(): array {
        return $this->data;
    }

    /**
     * Get validation errors.
     *
     * @return array List of validation errors
     */
    public function getErrors(): array {
        return $this->errors;
    }

    /**
     * Get the first validation error if any exist.
     *
     * @return mixed The first error or null if no errors
     */
    public function getFirstError(): mixed {
        return $this->errors[0] ?? null;
    }

    /**
     * Clear all data and errors.
     *
     * @return self For method chaining
     */
    public function clear(): self {
        $this->data = [];
        $this->errors = [];

        return $this;
    }
}