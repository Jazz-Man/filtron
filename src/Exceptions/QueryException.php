<?php

namespace Filtron\Exceptions;

use InvalidArgumentException;

final class QueryException extends InvalidArgumentException {

    public const MESSAGE_UNKNOWN_OPERATOR = 'Unknown or unsupported comparison operator `%s`';

    public static function dueToUnknownOperator( string $operator ): self {
        return new self( \sprintf( self::MESSAGE_UNKNOWN_OPERATOR, $operator ) );
    }
}
