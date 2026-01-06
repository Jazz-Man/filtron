<?php

declare( strict_types=1 );

namespace Filtron\Data;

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
         *
         * @return mixed Extracted value or default if not found
         */
    public static function get(
        mixed $item,
        string $path,
        mixed $default = null,
        string $separator = '.'
    ): mixed {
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
