<?php

declare( strict_types=1 );

namespace Filtron\Support;

use Exception;
use Filtron\Collections\ErrorStack;
use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\DataObject;
use Filtron\Dto\FieldConfigDto;
use Filtron\Dto\ValidationError;
use Filtron\Exceptions\DeserializationException;
use JetBrains\PhpStorm\Deprecated;

/**
 * @TODO
 * - add pagination
 * - and items count
 */
class DataLoader {

    private array $data = [];

    private array $errors = []; // Maintains backward compatibility
    private ErrorStack $errorStack; // New structured error handling

    /**
     * @throws Exception
     */
    public function __construct( private readonly array $originalData, private readonly FieldConfigCollection $fieldCollection ) {

        $this->errorStack = new ErrorStack();

        if ( $fieldCollection->isEmpty() ) {
            throw new Exception( 'Field collection is empty.' );
        }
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

        /** @var FieldConfigDto $fieldConfig */
        foreach ( $this->fieldCollection as $fieldConfig ) {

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

    public function addTestData(): void {

        foreach ( $this->originalData as $key => $object ) {
            if ( ! \is_array( $object ) ) {
                throw new DeserializationException( \sprintf( 'Cannot deserialize non-array value to stdClass. Got: %s', get_debug_type( $object ) ) );
            }

            $dataObject = new DataObject( $object );

            /** @var FieldConfigDto $fieldConfig */
            foreach ( $this->fieldCollection as $fieldConfig ) {

                $value = $fieldConfig->extract( $object );

                $validationResult = $fieldConfig->validate( $value );

                if ( ! $validationResult->isValid() ) {


                    continue;
                }

                $dataObject->{$fieldConfig->name} = $value;

            }

            $this->data[] = $dataObject;

        }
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
