<?php

declare( strict_types=1 );

namespace Filtron\Support;

use ArrayIterator;
use Closure;
use Exception;
use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\DataObject;
use Filtron\Dto\FieldConfigDto;
use Filtron\Exceptions\DeserializationException;
use IteratorAggregate;

/**
 * @TODO
 * - add pagination
 * - and items count
 */
final readonly class DataLoader implements IteratorAggregate {

    /**
         * @var ArrayIterator<DataObject>
         */
    private ArrayIterator $data;

    /**
     * @throws Exception
     */
    public function __construct(
        Closure|iterable $source,
        private FieldConfigCollection $fieldCollection
    ) {

        if ( $fieldCollection->isEmpty() ) {
            throw new Exception( 'Field collection is empty.' );
        }

        $originalData = ResolveIterator::resolveIterator( $source );

        if ( $originalData instanceof ArrayIterator && $originalData->count() === 0 ) {
            throw new Exception( 'No data provided' );
        }

        $this->data = new ArrayIterator();

        $this->processData( $originalData );

    }

    /**
     * Get the processed and validated data.
     *
     * @return ArrayIterator<DataObject>
     *
     * @throws Exception
     */
    public function getIterator(): ArrayIterator {

        if ( $this->data->count() === 0 ) {
            throw new Exception( 'No data provided' );
        }

        return $this->data;
    }
    
    /**
     * @throws Exception
     */
    private function processData( iterable $source ): void {

        foreach ( $source as $key => $object ) {
            if ( ! \is_array( $object ) ) {
                throw new DeserializationException( \sprintf( 'Cannot deserialize non-array value to stdClass. Got: %s', get_debug_type( $object ) ) );
            }

            $dataObject = new DataObject( $object );

            /** @var FieldConfigDto $fieldConfig */
            foreach ( $this->fieldCollection as $fieldConfig ) {

                $value = $fieldConfig->extract( $object );

                $validationResult = $fieldConfig->validate( $value );

                if ( ! $validationResult->isValid() ) {

                   throw new Exception( 'Validation failed' );
                }

                $dataObject->{$fieldConfig->name} = $value;

            }

            $this->data->append( $dataObject );

        }
    }
}
