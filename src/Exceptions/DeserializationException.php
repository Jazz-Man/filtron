<?php

declare( strict_types=1 );

namespace Filtron\Exceptions;

use RuntimeException;

final class DeserializationException extends RuntimeException {

    public static function requiredFieldMissing( string $className, string $field ): self {
        return new self(
            \sprintf( 'Required field "%s" is missing for class "%s"', $field, $className )
        );
    }

    public static function invalidType( string $className, string $field, string $expectedType, mixed $actualValue ): self {
        $actualType = get_debug_type( $actualValue );

        return new self(
            \sprintf(
                'Invalid type for field "%s" in class "%s". Expected "%s", got "%s"',
                $field,
                $className,
                $expectedType,
                $actualType
            )
        );
    }
}
