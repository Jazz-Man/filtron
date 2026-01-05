<?php

declare( strict_types=1 );

namespace Filtron\Validation;

use Filtron\Validation\TypeValidator;

/**
 * Supported scalar types for property type casting.
 */
enum TypeEnum: string {

    case Int = 'int';
    case Float = 'float';
    case String = 'string';
    case Bool = 'bool';
    case Array = 'array';

    /**
     * Cast value to this type.
     */
    public function cast( mixed $value ): mixed {
        return match ( $this ) {
            self::Int => (int) $value,
            self::Float => (float) $value,
            self::String => (string) $value,
            self::Bool => (bool) $value,
            self::Array => (array) $value,
        };
    }

    /**
     * Validate if value can be safely cast to this type.
     * Returns true if value is valid, false otherwise.
     */
    public function validate( mixed $value ): bool {
        if ( null === $value ) {
            return true; // Nullable is handled separately
        }

        return match ( $this ) {
            self::Int => TypeValidator::isInt( $value ),
            self::Float => TypeValidator::isFloat( $value ),
            self::String => TypeValidator::isString( $value ),
            self::Bool => TypeValidator::isBool( $value ),
            self::Array => TypeValidator::isArray( $value ),
        };
    }

    /**
     * Try to create Type from string.
     */
    public static function tryFromName( string $typeName ): ?self {
        return match ( $typeName ) {
            'int' => self::Int,
            'float' => self::Float,
            'string' => self::String,
            'bool' => self::Bool,
            'array' => self::Array,
            default => null,
        };
    }
}
