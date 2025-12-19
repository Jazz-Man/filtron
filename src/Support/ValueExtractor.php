<?php

declare( strict_types=1 );

namespace Filtron\Support;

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
        ?FieldConfigDto $fieldConfig = null
    ): mixed {
        // If no FieldConfigDto provided, use existing dot notation behavior (backward compatibility)
        if ( null === $fieldConfig ) {
            return self::getByPath( item: $item, path: $path, default: $default, separator: $separator );
        }

        // For FieldConfigDto, we do basic value extraction as it doesn't support external loaders
        return self::getByPath( item: $item, path: $path, default: $default, separator: $separator );

    }

    /**
     * Process multiple items using individual value extraction.
     *
     * @param array               $items       Array of items to process
     * @param string              $field       The field name being processed
     * @param FieldConfigDto|null $fieldConfig Field configuration
     * @param mixed               $default     Default value
     * @param string              $separator   Path separator
     *
     * @return array Array of processed values
     */
    public static function getBatch(
        array $items,
        string $field,
        ?FieldConfigDto $fieldConfig = null,
        mixed $default = null,
        string $separator = '.'
    ): array {
        // Process each item individually with regular dot notation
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
     */
    private static function getByPath( mixed $item, string $path, mixed $default, string $separator = '.' ): mixed {
        if ( empty( $path ) ) {
            return $item; // Return the original item when path is empty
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
}
