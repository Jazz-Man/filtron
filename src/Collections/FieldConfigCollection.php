<?php

declare( strict_types=1 );

namespace Filtron\Collections;

use ArrayIterator;
use Countable;
use Filtron\Dto\FieldConfigDto;
use InvalidArgumentException;
use IteratorAggregate;
use JetBrains\PhpStorm\Deprecated;

/**
 * Class FieldConfigCollection.
 *
 * Manages an array of FieldConfigDto objects.
 */
#[Deprecated]
class FieldConfigCollection implements Countable, IteratorAggregate {

    /**
     * @var array<FieldConfigDto> Array of field configurations
     */
    private array $fieldConfigs = [];

    /**
     * Creates a new FieldConfigCollection with optional initial field configs.
     *
     * @param FieldConfigDto[] $fieldConfigs Initial field configurations
     */
    public function __construct( array $fieldConfigs = [] ) {

        if ( ! empty( $fieldConfigs ) ) {
            foreach ( $fieldConfigs as $fieldConfig ) {
                if ( ! $fieldConfig instanceof FieldConfigDto ) {
                    throw new InvalidArgumentException( 'All items must be instances of FieldConfigDto' );
                }
                $this->add( $fieldConfig );
            }
        }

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
     * Gets a FieldConfigDto by name.
     *
     * @param string $name The name of the field configuration to retrieve
     *
     * @return FieldConfigDto|null The field configuration if found, null otherwise
     */
    public function get( string $name ): ?FieldConfigDto {
        return $this->fieldConfigs[$name] ?? null;
    }

    /**
     * Gets all FieldConfigs in the collection.
     *
     * @return array<FieldConfigDto> Array of field configurations
     */
    public function all(): array {
        return $this->fieldConfigs;
    }

    /**
     * Removes a FieldConfigDto by name from the collection.
     *
     * @param string $name The name of the field configuration to remove
     *
     * @return bool True if the field configuration was removed, false if it didn't exist
     */
    public function remove( string $name ): bool {
        if ( ! isset( $this->fieldConfigs[$name] ) ) {
            return false;
        }

        unset( $this->fieldConfigs[$name] );

        return true;
    }

    /**
     * Checks if a FieldConfigDto with the given name exists in the collection.
     *
     * @param string $name The name of the field configuration to check for
     *
     * @return bool True if the field configuration exists, false otherwise
     */
    public function has( string $name ): bool {
        return isset( $this->fieldConfigs[$name] );
    }

    /**
     * Clears all FieldConfigs from the collection.
     */
    public function clear(): void {
        $this->fieldConfigs = [];
    }

    /**
     * Counts the number of FieldConfigs in the collection.
     *
     * @return int The number of field configurations
     */
    public function count(): int {
        return \count( $this->fieldConfigs );
    }

    /**
     * Gets an iterator for the collection.
     *
     * @return ArrayIterator<int, FieldConfigDto>
     */
    public function getIterator(): ArrayIterator {
        return new ArrayIterator( $this->fieldConfigs );
    }
}
