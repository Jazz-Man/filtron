<?php

declare( strict_types=1 );

namespace Filtron\Support;

use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\Exceptions\QueryException;
use Filtron\FieldConfig;
use Closure;

/**
 * Extract values from arrays and objects using dot notation.
 */
class ValueExtractor {

    /**
         * Get a value from an array or object using dot notation.
         *
         * @param mixed  $item      The item to extract from (array or object)
         * @param string $path      The path in dot notation (e.g., 'user.address.city')
         * @param mixed  $default   Default value if path not found
         * @param string $separator Path separator (default: '.')
         * @param \Filtron\FieldConfig|null $fieldConfig Optional field configuration for external data resolution
         *
         * @return mixed Extracted or loaded value
         *
         * @throws \Filtron\Exceptions\QueryException on required field missing with Throw strategy
         */
    public static function get( mixed $item, string $path, mixed $default = null, string $separator = '.', ?\Filtron\FieldConfig $fieldConfig = null ): mixed {
        // If no FieldConfig provided, use existing dot notation behavior (backward compatibility)
        if ( $fieldConfig === null ) {
            if ( empty( $path ) ) {
                return $item;
            }

            $keys = explode( $separator, $path );
            $value = $item;

            foreach ( $keys as $key ) {
                if ( \is_array( $value ) ) {
                    if ( ! \array_key_exists( $key, $value ) ) {
                        return $default;
                    }
                    $value = $value[$key];
                } elseif ( \is_object( $value ) ) {
                    if ( ! property_exists( $value, $key ) && ! isset( $value->{$key} ) ) {
                        return $default;
                    }
                    $value = $value->{$key};
                } else {
                    return $default;
                }
            }

            return $value;
        }

        // Use FieldConfig to determine resolution strategy
        if ( $fieldConfig->loader === null ) {
            // No loader - use dot notation on fieldConfig->field if provided, otherwise use original path
            $fieldPath = $fieldConfig->field ?? $path;
            if ( empty( $fieldPath ) ) {
                return $item;
            }

            $keys = explode( $separator, $fieldPath );
            $value = $item;

            foreach ( $keys as $key ) {
                if ( \is_array( $value ) ) {
                    if ( ! \array_key_exists( $key, $value ) ) {
                        return $default;
                    }
                    $value = $value[$key];
                } elseif ( \is_object( $value ) ) {
                    if ( ! property_exists( $value, $key ) && ! isset( $value->{$key} ) ) {
                        return $default;
                    }
                    $value = $value->{$key};
                } else {
                    return $default;
                }
            }

            return $value;
        } else {
            // Has loader - extract identifier and invoke loader
            if ( $fieldConfig->identifier === null ) {
                throw new \Filtron\Exceptions\QueryException( 'FieldConfig with loader must have identifier property set' );
            }

            // Extract identifier value using dot notation
            $identifierValue = self::get( $item, $fieldConfig->identifier, $default, $separator );

            // Create context for loader
            $context = [
                'field' => $fieldConfig->name,
                'item' => $item,
                'identifier_path' => $fieldConfig->identifier,
            ];

            // Check if loader supports batch loading
            if ($fieldConfig->loader instanceof FieldDataLoaderInterface && method_exists($fieldConfig->loader, 'loadBatch')) {
                // For individual item processing, we still call load() method
                // Batch loading is handled at a higher level where multiple items can be processed together
                try {
                    $loadedValue = $fieldConfig->loader->load($identifierValue, $context);

                    // Apply type validation if specified
                    if ( $fieldConfig->type !== null ) {
                        $loadedValue = self::validateType( $loadedValue, $fieldConfig->type, $fieldConfig );
                    }
                } catch (\Exception $e) {
                    // Apply error strategy
                    return self::applyErrorStrategy($fieldConfig, $e);
                }
            } else {
                // Invoke loader based on type (interface or closure)
                try {
                    if ( $fieldConfig->loader instanceof \Filtron\Contracts\FieldDataLoaderInterface ) {
                        $loadedValue = $fieldConfig->loader->load( $identifierValue, $context );
                    } else {
                        // Closure loader
                        $loadedValue = ( $fieldConfig->loader )( $identifierValue, $context );
                    }

                    // Apply type validation if specified
                    if ( $fieldConfig->type !== null ) {
                        $loadedValue = self::validateType( $loadedValue, $fieldConfig->type, $fieldConfig );
                    }
                } catch ( \Exception $e ) {
                    // Apply error strategy
                    return self::applyErrorStrategy( $fieldConfig, $e );
                }
            }

            return $loadedValue;
        }
    }

    /**
     * Process multiple items with potential batch loading for external fields.
     *
     * @param array $items Array of items to process
     * @param string $field The field name being processed
     * @param \Filtron\FieldConfig|null $fieldConfig Field configuration
     * @param mixed $default Default value
     * @param string $separator Path separator
     * @return array Array of processed values
     */
    public static function getBatch(array $items, string $field, ?FieldConfig $fieldConfig = null, mixed $default = null, string $separator = '.'): array {
        // If no FieldConfig or no loader, process each item individually with regular dot notation
        if ($fieldConfig === null || $fieldConfig->loader === null) {
            $results = [];
            foreach ($items as $key => $item) {
                $results[$key] = self::get($item, $field, $default, $separator, $fieldConfig);
            }
            return $results;
        }

        // Check if the loader supports batch loading
        if ($fieldConfig->loader instanceof FieldDataLoaderInterface && method_exists($fieldConfig->loader, 'loadBatch')) {
            // Extract all identifier values for batch processing
            $identifierValues = [];
            $itemKeys = []; // Keep track of original item keys

            foreach ($items as $key => $item) {
                $identifierValue = self::get($item, $fieldConfig->identifier, $default, $separator);
                $identifierValues[$key] = $identifierValue;
                $itemKeys[] = $key;
            }

            // Create context for loader
            $context = [
                'field' => $fieldConfig->name,
                'identifier_path' => $fieldConfig->identifier,
            ];

            try {
                // Call batch loader
                $batchResults = $fieldConfig->loader->loadBatch($identifierValues, $context);

                // Process results with type validation and error handling
                $results = [];
                foreach ($itemKeys as $key) {
                    $loadedValue = $batchResults[$key] ?? $default;

                    // Apply type validation if specified
                    if ($fieldConfig->type !== null) {
                        try {
                            $loadedValue = self::validateType($loadedValue, $fieldConfig->type, $fieldConfig);
                        } catch (\Exception $e) {
                            // Apply error strategy
                            $loadedValue = self::applyErrorStrategy($fieldConfig, $e);
                        }
                    }

                    $results[$key] = $loadedValue;
                }

                return $results;
            } catch (\Exception $e) {
                // If batch loading fails, fall back to individual loading
                $results = [];
                foreach ($items as $key => $item) {
                    $results[$key] = self::get($item, $field, $default, $separator, $fieldConfig);
                }
                return $results;
            }
        } else {
            // Loader doesn't support batch, process individually
            $results = [];
            foreach ($items as $key => $item) {
                $results[$key] = self::get($item, $field, $default, $separator, $fieldConfig);
            }
            return $results;
        }
    }

    /**
     * Check if a path exists in an item.
     *
     * @param mixed  $item      The item to check
     * @param string $path      The path in dot notation
     * @param string $separator Path separator (default: '.')
     */
    public static function has( mixed $item, string $path, string $separator = '.' ): bool {
        if ( empty( $path ) ) {
            return true;
        }

        $keys = explode( $separator, $path );
        $value = $item;

        foreach ( $keys as $key ) {
            if ( \is_array( $value ) ) {
                if ( ! \array_key_exists( $key, $value ) ) {
                    return false;
                }
                $value = $value[$key];
            } elseif ( \is_object( $value ) ) {
                if ( ! property_exists( $value, $key ) && ! isset( $value->{$key} ) ) {
                    return false;
                }
                $value = $value->{$key};
            } else {
                return false;
            }
        }

        return true;
    }

    /**
     * Validate loaded value against specified type.
     *
     * @param mixed $value The value to validate
     * @param \Filtron\Enums\Type $type The expected type
     * @param \Filtron\FieldConfig $config The field configuration
     * @return mixed The validated/coerced value
     * @throws \Filtron\Exceptions\QueryException on type validation failure
     */
    private static function validateType(mixed $value, \Filtron\Enums\Type $type, \Filtron\FieldConfig $config): mixed {
        return match($type) {
            \Filtron\Enums\Type::String => is_string($value) ? $value : (string)$value,
            \Filtron\Enums\Type::Int => is_int($value) ? $value : (int)$value,
            \Filtron\Enums\Type::Float => is_float($value) || is_int($value) ? (float)$value : (float)$value,
            \Filtron\Enums\Type::Bool => is_bool($value) ? $value :
                // For boolean, only allow clear boolean values or values that can be reasonably coerced
                // According to the test, this should throw exception for non-boolean values
                throw new \Filtron\Exceptions\QueryException("Value cannot be coerced to boolean for field {$config->name}"),
            \Filtron\Enums\Type::Array => is_array($value) ? $value : throw new \Filtron\Exceptions\QueryException("Value is not an array for field {$config->name}"),
            default => $value,  // No type specified, accept any
        };
    }

    /**
     * Apply error strategy based on FieldConfig settings.
     *
     * @param \Filtron\FieldConfig $config The field configuration
     * @param \Exception $exception The exception that occurred
     * @return mixed The appropriate value based on error strategy
     * @throws \Filtron\Exceptions\QueryException if error strategy is to throw
     */
    private static function applyErrorStrategy(\Filtron\FieldConfig $config, \Exception $exception): mixed {
        $strategy = $config->errorStrategy ?? ($config->required ? \Filtron\Enums\ErrorStrategy::Throw : \Filtron\Enums\ErrorStrategy::UseDefault);

        return match($strategy) {
            \Filtron\Enums\ErrorStrategy::Throw => throw new \Filtron\Exceptions\QueryException("Field {$config->name} failed to load: {$exception->getMessage()}"),
            \Filtron\Enums\ErrorStrategy::Skip => null,  // Return null to indicate skip in filtering context
            \Filtron\Enums\ErrorStrategy::UseDefault => $config->defaultValue,
        };
    }

    /**
     * Get multiple values from an item.
     *
     * @param mixed                           $item      The item to extract from
     * @param array<string|array-key, string> $paths     Array of paths in dot notation
     * @param string                          $separator Path separator (default: '.')
     *
     * @return array<string, mixed>
     */
    public static function getMany(
        mixed $item,
        array $paths,
        string $separator = '.'
    ): array {
        $result = [];

        foreach ( $paths as $alias => $path ) {
            $name_alias = \is_int( $alias ) ? $path : $alias;

            $result[$name_alias] = self::get( item: $item, path: $path, separator: $separator );
        }

        return $result;
    }
}
