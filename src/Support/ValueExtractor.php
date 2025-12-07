<?php

declare( strict_types=1 );

namespace Filtron\Support;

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
         */
    public static function get( mixed $item, string $path, mixed $default = null, string $separator = '.' ): mixed {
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
