<?php

namespace Filtron\Exceptions;

use InvalidArgumentException;

final class QueryException extends InvalidArgumentException {

    public const MESSAGE_UNKNOWN_OPERATOR = 'Unknown or unsupported comparison operator `%s`';

    public const MESSAGE_INVALID_BETWEEN = 'The value used for comparison with the `%s` operator must be an list containing 2 values, the minimum and maximum values.';

    public const MESSAGE_EMPTY_STRING = 'The value used for comparison with the `%s` operator must be an list containing 2 values, the minimum and maximum values.';

    public const MESSAGE_INVALID_IN = 'The value used for comparison with the `%s` operator must be an array.';

    public const MESSAGE_INVALID_REGEXP = 'The value used for comparison with the `%s` operator must be a valid regular expression pattern string.';

    public const MESSAGE_INVALID_CONTAINS_STRING = 'The value used for comparison with the `%s` operator must be a non empty string.';

    public static function dueToInvalidContainsString( string $operator ): self {
        return new self( \sprintf( self::MESSAGE_INVALID_CONTAINS_STRING, $operator ) );
    }

    public static function dueToUnknownOperator( string $operator ): self {
        return new self( \sprintf( self::MESSAGE_UNKNOWN_OPERATOR, $operator ) );
    }

    public static function dueToInvalidIn( string $operator ): self {
        return new self( \sprintf( self::MESSAGE_INVALID_IN, $operator ) );
    }

    public static function dueToInvalidBetween( string $operator ): self {
        return new self( \sprintf( self::MESSAGE_INVALID_BETWEEN, $operator ) );
    }

    public static function dueToInvalidRegexp( string $operator ): self {
        return new self( \sprintf( self::MESSAGE_INVALID_REGEXP, $operator ) );
    }

    public static function dueToEmptyString( string $operator ): self {
        return new self( \sprintf( self::MESSAGE_EMPTY_STRING, $operator ) );
    }
}
