<?php

declare( strict_types=1 );

namespace Filtron\Validation;

/**
 * Type validation utilities.
 * Used by both Comparison enum and Type enum to avoid duplication.
 */
final class TypeValidator {

    /**
         * Check if value is valid integer or can be safely cast to int.
         */
    public static function isInt( mixed $value ): bool {
        return false !== filter_var( value: $value, filter: FILTER_VALIDATE_INT ) && ! \is_bool( $value );
    }

    /**
     * Check if value is valid float or can be safely cast to float.
     */
    public static function isFloat( mixed $value ): bool {
        return false !== filter_var( value: $value, filter: FILTER_VALIDATE_FLOAT ) && ! \is_bool( $value );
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
               || is_numeric( $value )
               || ( \is_object( $value ) && method_exists( object_or_class: $value, method: '__toString' ) );
    }

    /**
     * Check if value is valid bool or can be recognized as bool.
     * Uses FILTER_VALIDATE_BOOLEAN which recognizes: "1", "true", "on", "yes" as true
     * and "0", "false", "off", "no", "" as false. Other values return false.
     */
    public static function isBool( mixed $value ): bool {
        // For boolean inputs, return true directly since they are already valid
        if ( \is_bool( $value ) ) {
            return true;
        }

        // Check if the string representation is one of the valid boolean representations
        // that FILTER_VALIDATE_BOOLEAN recognizes
        if ( \is_string( $value ) ) {
            $normalized = strtolower( trim( $value ) );
            // Note: According to requirements, we should use FILTER_VALIDATE_BOOLEAN behavior
            // which recognizes: "1", "true", "on", "yes" as true and "0", "false", "off", "no", "" as false
            $validBoolStrings = ['1', 'true', 'on', 'yes', '0', 'false', 'off', 'no', ''];

            return \in_array( needle: $normalized, haystack: $validBoolStrings, strict: true );
        }

        // For non-string, non-boolean values, return false since they are not string representations
        // of booleans that FILTER_VALIDATE_BOOLEAN would process
        return false;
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
        return \is_string( $subject ) && 1 === preg_match( pattern: $pattern, subject: $subject );
    }

    /**
     * Check if subject contains needle.
     */
    public static function contains( mixed $subject, string $needle ): bool {
        return \is_string( $subject ) && str_contains( haystack: $subject, needle: $needle );
    }

    /**
     * Check if subject starts with prefix.
     */
    public static function startsWith( mixed $subject, string $prefix ): bool {
        return \is_string( $subject ) && str_starts_with( haystack: $subject, needle: $prefix );
    }

    /**
     * Check if subject ends with suffix.
     */
    public static function endsWith( mixed $subject, string $suffix ): bool {
        return \is_string( $subject ) && str_ends_with( haystack: $subject, needle: $suffix );
    }

    // ============================================================================
    // ARRAY VALIDATIONS
    // ============================================================================

    /**
     * Check if value is in array with strict comparison.
     */
    public static function inArrayStrict( mixed $subject, array $array ): bool {
        return \in_array( needle: $subject, haystack: $array, strict: true );
    }

    /**
     * Check if value is in array with loose comparison.
     */
    public static function inArrayLoose( mixed $subject, array $array ): bool {
        return \in_array( needle: $subject, haystack: $array, strict: false );
    }

    /**
     * Check if value is between min and max (inclusive).
     * For numeric values, uses appropriate numeric validation with range options.
     * For non-numeric values, falls back to standard comparison.
     */
    public static function between( mixed $subject, mixed $min, mixed $max ): bool {
        // Check if all values are numeric (int or float)
        $subjectIsNumeric = is_numeric( $subject );
        $minIsNumeric = is_numeric( $min );
        $maxIsNumeric = is_numeric( $max );

        if ( $subjectIsNumeric && $minIsNumeric && $maxIsNumeric ) {
            // Convert to numbers for proper numeric comparison
            $subjectNum = $subject + 0; // This converts to int or float appropriately
            $minNum = $min + 0;
            $maxNum = $max + 0;

            // Determine if we're working with integers or floats
            $allInts = (int) $subjectNum === $subjectNum
                       && (int) $minNum === $minNum
                       && (int) $maxNum === $maxNum;

            if ( $allInts ) {
                // Use integer validation with range
                $subjectInt = (int) $subjectNum;
                $minInt = (int) $minNum;
                $maxInt = (int) $maxNum;

                // Validate that the subject is within the integer range
                $options = [
                    'options' => [
                        'min_range' => $minInt,
                        'max_range' => $maxInt,
                    ],
                ];

                return false !== filter_var( value: $subjectInt, filter: FILTER_VALIDATE_INT, options: $options );
            }
            // Use float validation with range
            $subjectFloat = (float) $subjectNum;
            $minFloat = (float) $minNum;
            $maxFloat = (float) $maxNum;

            // Validate that the subject is within the float range
            $options = [
                'options' => [
                    'min_range' => $minFloat,
                    'max_range' => $maxFloat,
                ],
            ];

            return false !== filter_var( value: $subjectFloat, filter: FILTER_VALIDATE_FLOAT, options: $options );

        }

        // For non-numeric values, use the original comparison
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
    // FILTER VALIDATION METHODS
    // ============================================================================

    /**
     * Check if value is a valid email address using FILTER_VALIDATE_EMAIL.
     */
    public static function isEmail( mixed $value ): bool {
        return \is_string( $value ) && false !== filter_var( value: $value, filter: FILTER_VALIDATE_EMAIL );
    }

    /**
     * Check if value is a valid URL using FILTER_VALIDATE_URL.
     */
    public static function isUrl( mixed $value ): bool {
        return \is_string( $value ) && false !== filter_var( value: $value, filter: FILTER_VALIDATE_URL );
    }

    /**
     * Check if value is a valid IP address using FILTER_VALIDATE_IP.
     */
    public static function isIp( mixed $value ): bool {
        return \is_string( $value ) && false !== filter_var( value: $value, filter: FILTER_VALIDATE_IP );
    }

    /**
     * Check if value is a valid MAC address using FILTER_VALIDATE_MAC.
     */
    public static function isMac( mixed $value ): bool {
        return \is_string( $value ) && false !== filter_var( value: $value, filter: FILTER_VALIDATE_MAC );
    }

    /**
     * Check if value matches a given regular expression pattern using FILTER_VALIDATE_REGEXP.
     */
    public static function isRegexp( mixed $value, string $pattern ): bool {
        if ( ! \is_string( $value ) ) {
            return false;
        }

        // First check if the pattern itself is valid
        $result = preg_match( $pattern, '' );

        if ( false === $result || false === @preg_match( $pattern, '' ) ) {
            return false; // Invalid pattern
        }

        // Use FILTER_VALIDATE_REGEXP to validate if the value matches the pattern
        $options = ['options' => ['regexp' => $pattern]];

        return false !== filter_var( value: $value, filter: FILTER_VALIDATE_REGEXP, options: $options );
    }

    /**
     * Check if value is a valid domain name using FILTER_VALIDATE_DOMAIN.
     */
    public static function isDomain( mixed $value ): bool {
        if ( ! \is_string( $value ) ) {
            return false;
        }

        // Additional checks: domain names should not be empty and should not contain spaces
        if ( '' === $value || str_contains( haystack: $value, needle: ' ' ) ) {
            return false;
        }

        return false !== filter_var( value: $value, filter: FILTER_VALIDATE_DOMAIN );
    }

    // ============================================================================
    // RANGE VALIDATION METHODS
    // ============================================================================

    /**
     * Check if value is a valid integer within the specified range using FILTER_VALIDATE_INT with options.
     */
    public static function isIntWithRange( mixed $value, ?int $min = null, ?int $max = null ): bool {
        return self::validateNumericWithRange( value: $value, filter: FILTER_VALIDATE_INT, min: $min, max: $max );
    }

    /**
     * Check if value is a valid float within the specified range using FILTER_VALIDATE_FLOAT with options.
     */
    public static function isFloatWithRange( mixed $value, ?float $min = null, ?float $max = null ): bool {
        return self::validateNumericWithRange( value: $value, filter: FILTER_VALIDATE_FLOAT, min: $min, max: $max );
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

        $result = preg_match( $value, '' );

        return false !== $result;
    }

    /**
     * Private helper method to validate numeric values with optional range constraints.
     *
     * @param mixed          $value  The value to validate
     * @param int            $filter The filter constant to use (FILTER_VALIDATE_INT or FILTER_VALIDATE_FLOAT)
     * @param int|float|null $min    The minimum value constraint
     * @param int|float|null $max    The maximum value constraint
     *
     * @return bool True if the value is valid and within range (if specified), false otherwise
     */
    private static function validateNumericWithRange( mixed $value, int $filter, mixed $min, mixed $max ): bool {
        // First check if the value is a valid number according to the specified filter
        if ( false === filter_var( value: $value, filter: $filter ) ) {
            return false;
        }

        // Set up options for range validation
        $options = [];

        if ( null !== $min ) {
            $options['min_range'] = $min;
        }

        if ( null !== $max ) {
            $options['max_range'] = $max;
        }

        // If no range constraints, just validate that it's the correct numeric type
        if ( empty( $options ) ) {
            return true;
        }

        // Apply range validation
        return false !== filter_var( value: $value, filter: $filter, options: ['options' => $options] );
    }
}
