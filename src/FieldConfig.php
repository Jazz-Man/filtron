<?php

declare(strict_types=1);

namespace Filtron;

use Filtron\Enums\Type;
use Filtron\Enums\ErrorStrategy;
use Filtron\Contracts\FieldDataLoaderInterface;
use Closure;

/**
 * FieldConfig represents a configuration for a field in Filtron, supporting both 
 * regular fields with dot notation and external fields with loaders.
 */
final readonly class FieldConfig
{
    /**
     * Creates a new FieldConfig instance.
     *
     * @param string $name The name of the field
     * @param string|null $field The source field path using dot notation (for regular fields)
     * @param Type|null $type The type validation rule
     * @param bool $required Whether the field is required
     * @param mixed $defaultValue The default value to use when field is missing or invalid
     * @param FieldDataLoaderInterface|Closure|null $loader The external data loader (for external fields)
     * @param string|null $identifier The identifier field path for external loaders
     * @param ErrorStrategy|null $errorStrategy Strategy for handling errors (defaults to UseDefault for non-required, Throw for required)
     */
    public function __construct(
        public string $name,
        public ?string $field = null,
        public ?Type $type = null,
        public bool $required = false,
        public mixed $defaultValue = null,
        public FieldDataLoaderInterface|Closure|null $loader = null,
        public ?string $identifier = null,
        public ?ErrorStrategy $errorStrategy = null
    ) {
        if ($this->name === '') {
            throw new \InvalidArgumentException('Name must be a non-empty string');
        }

        if ($this->loader !== null && $this->identifier === null) {
            throw new \InvalidArgumentException('Identifier must be provided when loader is set');
        }

        if ($this->loader instanceof Closure) {
            // For closure validation, we rely on proper PHPDoc in implementation
        }
    }

    /**
     * Create a FieldConfig for a regular field with dot notation.
     *
     * @param string $name The name of the field
     * @param string|null $field The source field path using dot notation
     * @param Type|null $type The type validation rule
     * @param bool $required Whether the field is required
     * @param mixed $defaultValue The default value to use when field is missing or invalid
     * @param ErrorStrategy|null $errorStrategy Strategy for handling errors
     * @return self
     */
    public static function regular(
        string $name,
        ?string $field = null,
        ?Type $type = null,
        bool $required = false,
        mixed $defaultValue = null,
        ?ErrorStrategy $errorStrategy = null
    ): self {
        return new self(
            name: $name,
            field: $field,
            type: $type,
            required: $required,
            defaultValue: $defaultValue,
            loader: null,
            identifier: null,
            errorStrategy: $errorStrategy
        );
    }

    /**
     * Create a FieldConfig for an external field with loader.
     *
     * @param string $name The name of the field
     * @param \Filtron\Contracts\FieldDataLoaderInterface|callable $loader The external data loader
     * @param string $identifier The identifier field path for external loaders
     * @param Type|null $type The type validation rule
     * @param bool $required Whether the field is required
     * @param mixed $defaultValue The default value to use when field is missing or invalid
     * @param ErrorStrategy|null $errorStrategy Strategy for handling errors
     * @return self
     */
    public static function external(
        string $name,
        \Filtron\Contracts\FieldDataLoaderInterface|callable $loader,
        string $identifier,
        ?Type $type = null,
        bool $required = false,
        mixed $defaultValue = null,
        ?ErrorStrategy $errorStrategy = null
    ): self {
        return new self(
            name: $name,
            field: null,
            type: $type,
            required: $required,
            defaultValue: $defaultValue,
            loader: $loader,
            identifier: $identifier,
            errorStrategy: $errorStrategy
        );
    }
}