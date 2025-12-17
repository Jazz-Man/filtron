<?php

declare( strict_types=1 );

namespace Filtron\Support;

use Exception;
use Filtron\Contracts\FieldDataLoaderInterface;
use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\Exceptions\QueryException;
use Filtron\FieldConfig;
use Filtron\Dto\FieldConfigDto;

/**
 * Extract values from arrays and objects using dot notation.
 */
class ValueExtractor {

    public static function get(
        mixed $item,
        string $path,
        mixed $default = null,
        string $separator = '.',
        FieldConfig|FieldConfigDto|null $fieldConfig = null
    ): mixed {
        // If no FieldConfig provided, use existing dot notation behavior (backward compatibility)
        if ( null === $fieldConfig ) {
            return self::getByPath( item: $item, path: $path, default: $default, separator: $separator );
        }

        // Check which type of FieldConfig we have
        if ($fieldConfig instanceof FieldConfig) {
            // Use old FieldConfig to determine resolution strategy
            if ( null === $fieldConfig->loader ) {
                // No loader - use dot notation on fieldConfig->field if provided, otherwise use original path
                $fieldPath = $fieldConfig->field ?? $path;

                return self::getByPath( item: $item, path: $fieldPath, default: $default, separator: $separator );
            }

            // Has loader - extract identifier and invoke loader
            if ( null === $fieldConfig->identifier ) {
                throw new QueryException( 'FieldConfig with loader must have identifier property set' );
            }

            // Extract identifier value using dot notation
            $identifierValue = self::get(
                item: $item,
                path: $fieldConfig->identifier,
                default: $default,
                separator: $separator
            );

            $context = new FieldDataLoaderContext( item: $item, fieldConfig: $fieldConfig );

            // Invoke loader based on type (interface or closure)

            $loadedValue = null;

            try {

                if ( $fieldConfig->loader instanceof FieldDataLoaderInterface ) {
                    $loadedValue = $fieldConfig->loader->load( value: $identifierValue, context: $context );
                } elseif ( \is_callable( $fieldConfig->loader ) ) {
                    // Closure loader
                    $loadedValue = ( $fieldConfig->loader )( $identifierValue, $context );
                }

                if ( ! empty( $loadedValue ) ) {
                    // Apply type validation if specified

                    $loadedValue = self::validateType( value: $loadedValue, type: $fieldConfig->type, config: $fieldConfig );
                }

            } catch ( Exception $e ) {
                // Apply error strategy
                return self::applyErrorStrategy( config: $fieldConfig, exception: $e );
            }

            return $loadedValue;
        } elseif ($fieldConfig instanceof FieldConfigDto) {
            // For FieldConfigDto, we only do basic value extraction since it doesn't have loaders in this version
            return self::getByPath( item: $item, path: $path, default: $default, separator: $separator );
        }

        return self::getByPath( item: $item, path: $path, default: $default, separator: $separator );

    }

    /**
     * Process multiple items with potential batch loading for external fields.
     *
     * @param array            $items       Array of items to process
     * @param string           $field       The field name being processed
     * @param FieldConfig|FieldConfigDto|null $fieldConfig Field configuration
     * @param mixed            $default     Default value
     * @param string           $separator   Path separator
     *
     * @return array Array of processed values
     */
    public static function getBatch(
        array $items,
        string $field,
        FieldConfig|FieldConfigDto|null $fieldConfig = null,
        mixed $default = null,
        string $separator = '.'
    ): array {
        // If no FieldConfig or no loader, process each item individually with regular dot notation
        if ( null === $fieldConfig || !($fieldConfig instanceof FieldConfig) || null === $fieldConfig->loader ) {

            return array_map( callback: static fn ( $item ) => self::get(
                item: $item,
                path: $field,
                default: $default,
                separator: $separator,
                fieldConfig: $fieldConfig
            ), array: $items );
        }

        // We only handle batch loading for the old FieldConfig type which has a loader
        if ($fieldConfig instanceof FieldConfig && $fieldConfig->loader instanceof FieldDataLoaderInterface && method_exists(
            object_or_class: $fieldConfig->loader,
            method: 'loadBatch'
        ) ) {
            // Extract all identifier values for batch processing
            $identifierValues = [];
            $itemKeys = []; // Keep track of original item keys

            foreach ( $items as $key => $item ) {
                $identifierValue = self::get(
                    item: $item,
                    path: $fieldConfig->identifier,
                    default: $default,
                    separator: $separator
                );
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
                $batchResults = $fieldConfig->loader->loadBatch(
                    values: $identifierValues,
                    context: $context
                );

                // Process results with type validation and error handling
                $results = [];

                foreach ( $itemKeys as $key ) {
                    $loadedValue = $batchResults[$key] ?? $default;

                    // Apply type validation if specified
                    if ( null !== $fieldConfig->type ) {
                        try {
                            $loadedValue = self::validateType(
                                value: $loadedValue,
                                type: $fieldConfig->type,
                                config: $fieldConfig
                            );
                        } catch ( Exception $e ) {
                            // Apply error strategy
                            $loadedValue = self::applyErrorStrategy( config: $fieldConfig, exception: $e );
                        }
                    }

                    $results[$key] = $loadedValue;
                }

                return $results;
            } catch ( Exception $e ) {
                // If batch loading fails, fall back to individual loading

                return array_map( callback: static fn ( $item ) => self::get(
                    item: $item,
                    path: $field,
                    default: $default,
                    separator: $separator,
                    fieldConfig: $fieldConfig
                ), array: $items );
            }
        } else {
            // Loader doesn't support batch, process individually

            return array_map( callback: static fn ( $item ) => self::get(
                item: $item,
                path: $field,
                default: $default,
                separator: $separator,
                fieldConfig: $fieldConfig
            ), array: $items );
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

        $keys = explode( separator: $separator, string: $path );
        $value = $item;

        foreach ( $keys as $key ) {
            if ( \is_array( $value ) ) {
                if ( ! \array_key_exists( key: $key, array: $value ) ) {
                    return false;
                }
                $value = $value[$key];
            } elseif ( \is_object( $value ) ) {
                if ( ! property_exists( object_or_class: $value, property: $key ) && ! isset( $value->{$key} ) ) {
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

    /**
     * Get a value from an array or object using dot notation.
     *
     * @param mixed  $item      The item to extract from (array or object)
     * @param string $path      The path in dot notation (e.g., 'user.address.city')
     * @param mixed  $default   Default value if path not found
     * @param string $separator Path separator (default: '.')
     *
     * @return mixed Extracted value or default if not found
     *
     * @throws QueryException When path is empty
     */
    private static function getByPath( mixed $item, string $path, mixed $default, string $separator = '.' ): mixed {
        if ( empty( $path ) ) {
            throw new QueryException( 'Path cannot be empty' );
        }

        $keys = explode( separator: $separator, string: $path );
        $value = $item;

        foreach ( $keys as $key ) {
            if ( \is_array( $value ) ) {
                if ( ! \array_key_exists( key: $key, array: $value ) ) {
                    return $default;
                }
                $value = $value[$key];
            } elseif ( \is_object( $value ) ) {
                if ( ! property_exists( object_or_class: $value, property: $key ) && ! isset( $value->{$key} ) ) {
                    return $default;
                }
                $value = $value->{$key};
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Validate loaded value against specified type.
     *
     * @param mixed       $value  The value to validate
     * @param Type        $type   The expected type
     * @param FieldConfig|FieldConfigDto $config The field configuration
     *
     * @return mixed The validated/coerced value
     *
     * @throws QueryException on type validation failure
     */
    private static function validateType( mixed $value, Type $type, FieldConfig|FieldConfigDto $config ): mixed {
        $configName = $config instanceof FieldConfig ? $config->name : $config->name;
        return match ( $type ) {
            Type::String => \is_string( $value ) ? $value : (string) $value,
            Type::Int => \is_int( $value ) ? $value : (int) $value,
            Type::Float => (float) $value,
            Type::Bool => self::validateBoolean( value: $value, config: $config ),
            Type::Array => \is_array( $value ) ? $value : throw new QueryException( "Value is not an array for field {$configName}" ),
            default => $value,  // No type specified, accept any
        };
    }

    /**
     * Validate boolean value with appropriate coercion.
     *
     * @param mixed       $value  The value to validate
     * @param FieldConfig|FieldConfigDto $config The field configuration
     *
     * @return bool The validated boolean value
     *
     * @throws QueryException on type validation failure
     */
    private static function validateBoolean( mixed $value, FieldConfig|FieldConfigDto $config ): bool {
        if ( \is_bool( $value ) ) {
            return $value;
        }

        // Allow for common boolean representations (0 and 1)
        if ( \in_array( needle: $value, haystack: [0, 1], strict: true ) ) {
            return (bool) $value;
        }

        // Allow for string representations of boolean
        if ( \is_string( $value ) ) {
            $lowerValue = strtolower( $value );

            if ( \in_array( needle: $lowerValue, haystack: ['true', '1', 'yes', 'on'], strict: true ) ) {
                return true;
            }

            if ( \in_array( needle: $lowerValue, haystack: ['false', '0', 'no', 'off'], strict: true ) ) {
                return false;
            }
        }

        // For strict boolean validation, throw exception for non-boolean values
        $configName = $config instanceof FieldConfig ? $config->name : $config->name;
        throw new QueryException( "Value cannot be coerced to boolean for field {$configName}" );
    }

    /**
     * Apply error strategy based on FieldConfig settings.
     *
     * @param FieldConfig|FieldConfigDto $config    The field configuration
     * @param Exception   $exception The exception that occurred
     *
     * @return mixed The appropriate value based on error strategy
     *
     * @throws QueryException if error strategy is to throw
     */
    private static function applyErrorStrategy( FieldConfig|FieldConfigDto $config, Exception $exception ): mixed {
        $configName = $config instanceof FieldConfig ? $config->name : $config->name;
        $required = $config instanceof FieldConfig ? $config->required : $config->required;
        $defaultValue = $config instanceof FieldConfig ? $config->defaultValue : null;
        $strategy = $config instanceof FieldConfig ? $config->errorStrategy ?? ( $required ? ErrorStrategy::Throw : ErrorStrategy::UseDefault ) : ErrorStrategy::UseDefault;

        return match ( $strategy ) {
            ErrorStrategy::Throw => throw new QueryException( "Field {$configName} failed to load: {$exception->getMessage()}" ),
            ErrorStrategy::Skip => null,  // Return null to indicate skip in filtering context
            ErrorStrategy::UseDefault => $config instanceof FieldConfig ? $defaultValue : null,
        };
    }
}
