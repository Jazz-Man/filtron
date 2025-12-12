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
}