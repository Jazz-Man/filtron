<?php

declare( strict_types=1 );

namespace Filtron\Support;

use Exception;
use Filtron\Collections\ErrorStack;
use Filtron\Dto\DataObject;
use Filtron\Dto\FieldConfigDto;
use Filtron\Dto\ValidationError;
use Filtron\Exceptions\DeserializationException;
use Filtron\Serializer\ObjectDeserializer;
use JetBrains\PhpStorm\Deprecated;

/**
 * @TODO
 * - add pagination
 * - and items count
 */
class DataLoader {

    private array $data = [];

    /**
     * @var FieldConfigDto[]
     */
    private array $fieldConfigs = [];
    private array $errors = []; // Maintains backward compatibility
    private ErrorStack $errorStack; // New structured error handling

    public function __construct( private readonly array $originalData = [] ) {
        $this->errorStack = new ErrorStack();
    }

    /**
     * Add a field configuration with a callable to extract/transform the field value.
     *
     * @param FieldConfigDto $fieldConfig The field configuration
     *
     * @return self For method chaining
     *
     * @throws Exception
     */
    public function addField( FieldConfigDto $fieldConfig ): self {

        if ( isset( $this->fieldConfigs[$fieldConfig->name] ) ) {
            throw new Exception( \sprintf( 'Field %s already exists.', $fieldConfig->name ) );
        }

        $this->fieldConfigs[$fieldConfig->name] = $fieldConfig;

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
    #[Deprecated( 'Not sure whether to use it' )]
    public function addData( mixed $object, string $entityKey = '__entity' ): self {
        // Process each field configuration for this object
        $result = [];
        $objectErrors = [];

        foreach ( $this->fieldConfigs as $fieldConfig ) {

            // Call the callable with the object and field config to get the value
            $value = $fieldConfig->extract( $object );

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
     * @return array<DataObject>
     */
    public function addTestData(): array {
        $testResult = [];

        foreach ( $this->originalData as $key => $value ) {
            if ( ! \is_array( $value ) ) {
                throw new DeserializationException( \sprintf( 'Cannot deserialize non-array value to stdClass. Got: %s', get_debug_type( $value ) ) );
            }

            $testResult[$key] = ObjectDeserializer::deserialize( data: $value, fieldConfigs: $this->fieldConfigs );
        }

        return $testResult;
    }

    /**
     * Validates all data against the configured field configurations.
     *
     * @return bool True if all data items are valid, false otherwise
     */
    #[Deprecated( 'Not sure whether to use it' )]
    public function validate(): bool {
        return empty( $this->errors );
    }

    /**
     * Validates all data using the new structured approach.
     *
     * @return bool True if all data items are valid, false otherwise
     */
    #[Deprecated( 'Not sure whether to use it' )]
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
     * Get structured validation errors.
     *
     * @return ValidationError[] Array of ValidationError objects
     */
    public function getStructuredErrors(): array {
        return $this->errorStack->getErrors();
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
