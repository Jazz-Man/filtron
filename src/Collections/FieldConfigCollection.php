<?php

declare( strict_types=1 );

namespace Filtron\Collections;

use Countable;
use Exception;
use Filtron\Constants\ResolveIteratorInterface;
use Filtron\Dto\FieldConfigDto;
use Filtron\Traits\ResolveIteratorTrait;
use InvalidArgumentException;
use Traversable;

/**
 * Class FieldConfigCollection.
 *
 * Manages an array of FieldConfigDto objects.
 */
final class FieldConfigCollection implements Countable, ResolveIteratorInterface {

    use ResolveIteratorTrait;

    /**
     * @var array<FieldConfigDto> Array of field configurations
     */
    private array $fieldConfigs;

    public function __construct() {
        $this->fieldConfigs = [];
    }

    /**
     * Adds a FieldConfigDto to the collection.
     *
     * @param FieldConfigDto $fieldConfig The field configuration to add
     *
     * @return self Returns this collection for method chaining
     */
    public function add( FieldConfigDto $fieldConfig ): self {
        if ( \in_array( $fieldConfig->name, $this->fieldConfigs, true ) ) {
            throw new InvalidArgumentException( 'Field configuration with name "'.$fieldConfig->name.'" already exists' );
        }
        $this->fieldConfigs[$fieldConfig->name] = $fieldConfig;

        return $this;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function get( string $name ): FieldConfigDto {

        if ( ! isset( $this->fieldConfigs[$name] ) ) {
            throw new InvalidArgumentException( \sprintf( 'Field configuration with name "%s" does not exist', $name ) );
        }

        return $this->fieldConfigs[$name];
    }

    /**
     * Counts the number of FieldConfigs in the collection.
     *
     * @return int The number of field configurations
     */
    public function count(): int {

        if ( empty( $this->fieldConfigs ) ) {
            return 0;
        }

        return \count( $this->fieldConfigs );
    }

    public function isEmpty(): bool {
        return $this->count() === 0;
    }

    /**
     * Gets an iterator for the collection.
     *
     * @return Traversable<int, FieldConfigDto>
     *
     * @throws Exception
     */
    public function getIterator(): Traversable {

        yield from $this->resolveIterator( $this->fieldConfigs );
    }
}
