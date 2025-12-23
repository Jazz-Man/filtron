<?php

declare( strict_types=1 );

namespace Filtron\Support;

use ArrayIterator;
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

    /**
     * @var DataObject[]
     */
    private array $data = [];

    #[Deprecated( 'Not sure whether to use it' )]
    private array $errors = []; // Maintains backward compatibility
    #[Deprecated( 'Not sure whether to use it' )]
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

    /**
     * Get the processed and validated data.
     *
     * @return DataObject[] The processed data ready for use with Filtron
     *
     * @throws Exception
     */
    public function getData(): array {
        $this->processData();

        if ( empty( $this->data ) ) {
            throw new Exception( 'No data processed' );
        }

        return $this->data;
    }

    /**
     * @throws Exception
     */
    public function getIterator(): ArrayIterator {
        return new ArrayIterator( $this->getData() );
    }

    private function processData(): void {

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
}
