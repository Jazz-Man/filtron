<?php

namespace Filtron\Exceptions;

use InvalidArgumentException;

final class QueryException extends InvalidArgumentException {

    public static function dueToUnknownOperator( string $operator ): self {
        return new self( 'Unknown or unsupported comparison operator `'.$operator.'`' );
    }
}
