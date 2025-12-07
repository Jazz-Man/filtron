<?php

declare( strict_types=1 );

namespace Filtron\Enums;

/**
 * Enum for filter comparison operators.
 *
 * @deprecated
 */
enum Operator: string {

    case EQUAL = '=';
    case NOT_EQUAL = '!=';
    case GREATER_THAN = '>';
    case GREATER_THAN_OR_EQUAL = '>=';
    case LESS_THAN = '<';
    case LESS_THAN_OR_EQUAL = '<=';
    case LIKE = 'like';
    case NOT_LIKE = 'not_like';
    case IN = 'in';
    case NOT_IN = 'not_in';
    case CONTAINS = 'contains';
    case STARTS_WITH = 'starts_with';
    case ENDS_WITH = 'ends_with';
    case BETWEEN = 'between';
    case IS_NULL = 'is_null';
    case IS_NOT_NULL = 'is_not_null';

    /**
     * Get all available operators.
     *
     * @return array<string>
     */
    public static function values(): array {
        return array_column( self::cases(), 'value' );
    }

    /**
     * Check if operator requires a value.
     *
     * @deprecated
     */
    public function requiresValue(): bool {
        return ! \in_array( $this, [self::IS_NULL, self::IS_NOT_NULL], true );
    }

    /**
     * Check if operator requires an array value.
     *
     * @deprecated
     */
    public function requiresArray(): bool {
        return \in_array( $this, [self::IN, self::NOT_IN, self::BETWEEN], true );
    }
}
