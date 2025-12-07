<?php

declare( strict_types=1 );

namespace Filtron\Exceptions;

use Exception;

class InvalidOperatorException extends Exception {

    public static function unsupportedOperator( string $operator ): self {
        return new self( "Unsupported operator: {$operator}" );
    }
}
