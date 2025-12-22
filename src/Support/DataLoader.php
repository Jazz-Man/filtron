<?php

declare( strict_types=1 );

namespace Filtron\Support;

use Filtron\Collections\ErrorStack;
use Filtron\Dto\FieldConfigDto;
use Filtron\Dto\ValidationError;
use JetBrains\PhpStorm\Deprecated;

/**
 * @TODO
 * - add pagination
 * - and items count
 */
class DataLoader {

    /**
     * @var FieldConfigDto[]
     */
    private array $fieldConfigs = [];
    private array $data = [];
    private array $errors = []; // Maintains backward compatibility
    private ErrorStack $errorStack; // New structured error handling

    public function __construct() {
        $this->errorStack = new ErrorStack();
    }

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
            /** @var FieldConfigDto $fieldConfig */
            $fieldConfig = $fieldData['config'];

            /** @var callable $callable */
            $callable = $fieldData['callable'];

            // Call the callable with the object and field config to get the value
            $value = $callable( $object, $fieldConfig );

            // Validate the value using the field config's validation
            $validationResult = $fieldConfig->validateWithResult( $value );

            if ( ! $validationResult->isValid() ) {
                $objectErrors[$fieldConfig->name] = $validationResult->getErrors();
            } else {
                $result[$fieldConfig->name] = $value;
            }
        }

        if ( ! empty( $objectErrors ) ) {
            // Store errors for this data item using the new structured approach
            $validationError = new ValidationError( $object, $objectErrors );
            $this->errorStack->addError( $validationError );

            // Also maintain backward compatibility by storing in the old array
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
     * Validates all data using the new structured approach.
     *
     * @return bool True if all data items are valid, false otherwise
     */
    public function validateStructured(): bool {
        return ! $this->errorStack->hasErrors();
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
    #[Deprecated( 'Use getStructuredErrors() method which provides structured validation errors instead' )]
    public function getErrors(): array {
        return $this->errors;
    }

    /**
     * Get structured validation errors.
     *
     * @return ValidationError[] Array of ValidationError objects
     */
    public function getStructuredErrors(): array {
        return $this->errorStack->getErrors();
    }

    /**
     * Get all error messages from all validation errors as a flat array.
     *
     * @return array<string> Array of error messages
     */
    public function getAllErrorMessages(): array {
        return $this->errorStack->getAllErrorMessages();
    }

    /**
     * Get the first validation error if any exist.
     *
     * @return mixed The first error or null if no errors
     */
    #[Deprecated( 'Use getFirstStructuredError() method which provides structured validation error instead' )]
    public function getFirstError(): mixed {
        return $this->errors[0] ?? null;
    }

    /**
     * Get the first structured validation error if any exist.
     *
     * @return ValidationError|null The first ValidationError or null if no errors
     */
    public function getFirstStructuredError(): ?ValidationError {
        return $this->errorStack->getFirstError();
    }

    /**
     * Clear all data and errors.
     *
     * @return self For method chaining
     */
    public function clear(): self {
        $this->data = [];
        $this->errors = [];
        $this->errorStack->clear();

        return $this;
    }
}
