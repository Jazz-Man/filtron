<?php

declare( strict_types=1 );

namespace Filtron\Exceptions;

use InvalidArgumentException;
use Throwable;

final class InvalidArgument extends InvalidArgumentException {

    public static function dueToInvalidClass( string $className, ?Throwable $previous = null ): self {
        return new self(
            \sprintf( 'Class "%s" does not exist or cannot be instantiated', $className ),
            0,
            $previous
        );
    }
}
