<?php

namespace Filtron\Sorting;

use InvalidArgumentException;
use JetBrains\PhpStorm\Deprecated;
use JetBrains\PhpStorm\ExpectedValues;

#[Deprecated]
readonly class SortConfig {

    public const SORT_ASC = 'asc';
    public const SORT_DESC = 'desc';

    public string $direction;

    public function __construct( public string $field, #[ExpectedValues( values: [self::SORT_ASC, self::SORT_DESC] )] string $direction = self::SORT_ASC ) {
        self::validateDirection( $direction );

        $this->direction = $direction;
    }

    public static function validateDirection( string $direction ): void {
        if ( ! \in_array( $direction, [ self::SORT_ASC, self::SORT_DESC ], true ) ) {
            throw new InvalidArgumentException( 'Invalid direction. Must be "asc" or "desc"' );
        }
    }
}
