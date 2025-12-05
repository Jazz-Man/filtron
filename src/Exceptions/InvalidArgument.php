<?php

declare( strict_types=1 );

namespace Filtron\Exceptions;

use InvalidArgumentException;

class InvalidArgument extends InvalidArgumentException {

    public static function dueToInvalidChunkSize( int $length, string $method ): self {
        return new self( $method.'() expects the length to be a positive integer '.$length.' given.' );
    }

    public static function dueToInvalidDelimiterCharacter( string $delimiter, string $method ): self {
        return new self( $method.'() expects delimiter to be a single character; `'.$delimiter.'` given.' );
    }

    public static function dueToInvalidEnclosureCharacter( string $enclosure, string $method ): self {
        return new self( $method.'() expects enclosure to be a single character; `'.$enclosure.'` given.' );
    }

    public static function dueToInvalidColumnCount( int $columns_count, string $method ): self {
        return new self( $method.'() expects the column count to be greater or equal to -1 '.$columns_count.' given.' );
    }

    public static function dueToInvalidHeaderOffset( int $offset, string $method ): self {
        return new self( $method.'() expects header offset to be greater or equal to 0; `'.$offset.'` given.' );
    }

    public static function dueToInvalidRecordOffset( int $offset, string $method ): self {
        return new self( $method.'() expects the submitted offset to be a positive integer or 0, '.$offset.' given' );
    }

    public static function dueToInvalidColumnIndex( int|string $index, string $type, string $method ): self {
        return new self( $method.'() expects the '.$type.' index to be a valid string or integer, `'.$index.'` given' );
    }

    public static function dueToInvalidLimit( int $limit, string $method ): self {
        return new self( $method.'() expects the limit to be greater or equal to -1, '.$limit.' given.' );
    }

    public static function dueToInvalidOrder( string $order, string $method ): self {
        return new self( $method.'() expects `ASC` or `DESC` in a case-insensitive way, '.$order.' given.' );
    }

    public static function dueToInvalidOperator( string $operator, string $method ): self {
        return new self( $method.'() expects valid comparison operator in a case-insensitive way, '.$operator.' given.' );
    }

    public static function dueToInvalidSeekingPosition( int $position, string $method ): self {
        return new self( $method.'() can\'t seek stream to negative line '.$position );
    }

    public static function dueToInvalidThreshold( int $threshold, string $method ): self {
        return new self( $method.'() expects threshold to be null or a valid integer greater or equal to 1' );
    }
}
