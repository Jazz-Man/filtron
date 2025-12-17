<?php

declare( strict_types=1 );

namespace Filtron\Support;

use Exception;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\Exceptions\QueryException;

/**
 * Extract values from arrays and objects using dot notation.
 */
class ValueExtractor {

    public static function get(
        mixed $item,
        string $path,
        mixed $default = null,
        string $separator = '.',
        FieldConfigDto|null $fieldConfig = null
    ): mixed {
        // If no FieldConfigDto provided, use existing dot notation behavior (backward compatibility)
        if ( null === $fieldConfig ) {
            return self::getByPath( item: $item, path: $path, default: $default, separator: $separator );
        }

        // For FieldConfigDto, we only do basic value extraction since it doesn't have loaders
        return self::getByPath( item: $item, path: $path, default: $default, separator: $separator );

    }

    /**
     * Process multiple items with potential batch loading for external fields.
     *
     * @param array            $items       Array of items to process
     * @param string           $field       The field name being processed
     * @param FieldConfigDto|null $fieldConfig Field configuration
     * @param mixed            $default     Default value
     * @param string           $separator   Path separator
     *
     * @return array Array of processed values
     */
    public static function getBatch(
        array $items,
        string $field,
        FieldConfigDto|null $fieldConfig = null,
        mixed $default = null,
        string $separator = '.'
    ): array {
        // Process each item individually with regular dot notation
        // (Batch loading functionality was removed as FieldConfigDto doesn't support external loaders)
        return array_map( callback: static fn ( $item ) => self::get(
            item: $item,
            path: $field,
            default: $default,
            separator: $separator,
            fieldConfig: $fieldConfig
        ), array: $items );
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
