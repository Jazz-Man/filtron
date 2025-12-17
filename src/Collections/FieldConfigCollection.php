<?php

declare(strict_types=1);

namespace Filtron\Collections;

use Filtron\Dto\FieldConfigDto;
use Filtron\FieldConfig;
use ArrayIterator;
use Countable;
use IteratorAggregate;

/**
 * Class FieldConfigCollection
 *
 * Manages an array of FieldConfig objects.
 */
class FieldConfigCollection implements IteratorAggregate, Countable
{
    /**
     * @var array<FieldConfigDto|FieldConfig> Array of field configurations
     */
    private array $fieldConfigs = [];

    /**
     * Creates a new FieldConfigCollection with optional initial field configs.
     *
     * @param (FieldConfigDto|FieldConfig)[] $fieldConfigs Initial field configurations
     */
    public function __construct(array $fieldConfigs = [])
    {
        foreach ($fieldConfigs as $fieldConfig) {
            if (! $fieldConfig instanceof FieldConfigDto && ! $fieldConfig instanceof FieldConfig) {
                throw new \InvalidArgumentException('All items must be instances of FieldConfigDto or FieldConfig');
            }
            $this->add($fieldConfig);
        }
    }

    /**
     * Adds a FieldConfig to the collection.
     *
     * @param FieldConfigDto|FieldConfig $fieldConfig The field configuration to add
     *
     * @return self Returns this collection for method chaining
     */
    public function add(FieldConfigDto|FieldConfig $fieldConfig): self
    {
        $this->fieldConfigs[$fieldConfig->name] = $fieldConfig;

        return $this;
    }

    /**
     * Gets a FieldConfig by name.
     *
     * @param string $name The name of the field configuration to retrieve
     *
     * @return FieldConfigDto|FieldConfig|null The field configuration if found, null otherwise
     */
    public function get(string $name): FieldConfigDto|FieldConfig|null
    {
        return $this->fieldConfigs[$name] ?? null;
    }

    /**
     * Gets all FieldConfigs in the collection.
     *
     * @return array<FieldConfigDto|FieldConfig> Array of field configurations
     */
    public function all(): array
    {
        return $this->fieldConfigs;
    }

    /**
     * Removes a FieldConfig by name from the collection.
     *
     * @param string $name The name of the field configuration to remove
     * @return bool True if the field configuration was removed, false if it didn't exist
     */
    public function remove(string $name): bool
    {
        if (!isset($this->fieldConfigs[$name])) {
            return false;
        }

        unset($this->fieldConfigs[$name]);

        return true;
    }

    /**
     * Checks if a FieldConfig with the given name exists in the collection.
     *
     * @param string $name The name of the field configuration to check for
     * @return bool True if the field configuration exists, false otherwise
     */
    public function has(string $name): bool
    {
        return isset($this->fieldConfigs[$name]);
    }

    /**
     * Clears all FieldConfigs from the collection.
     *
     * @return void
     */
    public function clear(): void
    {
        $this->fieldConfigs = [];
    }

    /**
     * Counts the number of FieldConfigs in the collection.
     *
     * @return int The number of field configurations
     */
    public function count(): int
    {
        return count($this->fieldConfigs);
    }

    /**
     * Gets an iterator for the collection.
     *
     * @return ArrayIterator<int, FieldConfigDto|FieldConfig>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->fieldConfigs);
    }
}