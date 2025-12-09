<?php

declare( strict_types=1 );

namespace Filtron\Support;

/**
 * Type validation utilities.
 * Used by both Comparison enum and Type enum to avoid duplication.
 */
final class TypeValidator {

    /**
     * Check if value is valid integer or can be safely cast to int.
     */
    public static function isInt( mixed $value ): bool {
        return false !== filter_var( $value, FILTER_VALIDATE_INT ) && ! \is_bool( $value );
    }

    /**
     * Check if value is valid float or can be safely cast to float.
     */
    public static function isFloat( mixed $value ): bool {
        return false !== filter_var( $value, FILTER_VALIDATE_FLOAT ) && ! \is_bool( $value );
    }

    /**
     * Check if value is numeric (int, float, or numeric string).
     */
    public static function isNumeric( mixed $value ): bool {
        return is_numeric( $value ) || ( \is_string( $value ) && is_numeric( trim( $value ) ) );
    }

    /**
     * Check if value is valid string or can be cast to string.
     */
    public static function isString( mixed $value ): bool {
        return \is_string( $value )
            || \is_numeric( $value )
            || ( \is_object( $value ) && method_exists( $value, '__toString' ) );
    }

    /**
     * Check if value is valid bool or can be recognized as bool.
     */
    public static function isBool( mixed $value ): bool {
        if ( \is_bool( $value ) ) {
            return true;
        }

        // Accept common bool representations
        if ( \is_string( $value ) ) {
            $lower = strtolower( trim( $value ) );

            return \in_array( $lower, ['true', 'false', '1', '0', 'yes', 'no'], true );
        }

        return \is_int( $value ) && ( 0 === $value || 1 === $value );
    }

    /**
     * Check if value is array.
     */
    public static function isArray( mixed $value ): bool {
        return \is_array( $value );
    }

    // ============================================================================
    // STRING VALIDATIONS
    // ============================================================================

    /**
     * Check if subject matches regex pattern.
     */
    public static function matchesRegex( mixed $subject, string $pattern ): bool {
        return \is_string( $subject ) && 1 === preg_match( $pattern, $subject );
    }

    /**
     * Check if subject contains needle.
     */
    public static function contains( mixed $subject, string $needle ): bool {
        return \is_string( $subject ) && str_contains( $subject, $needle );
    }

    /**
     * Check if subject starts with prefix.
     */
    public static function startsWith( mixed $subject, string $prefix ): bool {
        return \is_string( $subject ) && str_starts_with( $subject, $prefix );
    }

    /**
     * Check if subject ends with suffix.
     */
    public static function endsWith( mixed $subject, string $suffix ): bool {
        return \is_string( $subject ) && str_ends_with( $subject, $suffix );
    }

    // ============================================================================
    // ARRAY VALIDATIONS
    // ============================================================================

    /**
     * Check if value is in array.
     */
    public static function inArray( mixed $subject, array $array, bool $strict = true ): bool {
        return \in_array( $subject, $array, $strict );
    }

    /**
     * Check if value is between min and max (inclusive).
     */
    public static function between( mixed $subject, mixed $min, mixed $max ): bool {
        return $subject >= $min && $subject <= $max;
    }

    /**
     * Check if array is valid "between" reference (array with exactly 2 elements).
     */
    public static function isValidBetweenArray( mixed $value ): bool {
        return \is_array( $value )
            && array_is_list( $value )
            && 2 === \count( $value );
    }

    // ============================================================================
    // REGEX PATTERN VALIDATION
    // ============================================================================

    /**
     * Check if string is a valid regex pattern.
     */
    public static function isValidRegexPattern( mixed $value ): bool {
        if ( ! \is_string( $value ) || '' === $value ) {
            return false;
        }

        return false !== @preg_match( $value, '' );
    }
}
