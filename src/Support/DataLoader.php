<?php

declare( strict_types=1 );

namespace Filtron\Support;

use ArrayIterator;
use Exception;
use Filtron\Collections\FieldConfigCollection;
use Filtron\Constants\ResolveIteratorInterface;
use Filtron\Dto\DataObject;
use Filtron\Dto\FieldConfigDto;
use Filtron\Exceptions\DeserializationException;
use Filtron\Traits\ResolveIteratorTrait;
use Generator;

/**
 * @TODO
 * - add pagination
 * - and items count
 */
final class DataLoader implements ResolveIteratorInterface {

    use ResolveIteratorTrait;

    /**
     * @var DataObject[]
     */
    private array $data = [];

    /**
     * @throws Exception
     */
    public function __construct(
        private readonly array $originalData,
        private readonly FieldConfigCollection $fieldCollection
    ) {

        if ( $fieldCollection->isEmpty() ) {
            throw new Exception( 'Field collection is empty.' );
        }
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

    /**
     * @throws Exception
     */
    public function processDataNewIterator(): Generator {

        yield from $this->mapIterator( function ( mixed $object ) {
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

            return $dataObject;
        }, $this->originalData );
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
