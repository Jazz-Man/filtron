<?php

declare( strict_types=1 );

namespace Filtron\Enums;

/**
 * Supported scalar types for property type casting.
 */
enum Type: string {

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
