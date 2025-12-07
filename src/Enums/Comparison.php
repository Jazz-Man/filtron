<?php

declare( strict_types=1 );

namespace Filtron\Enums;

use Filtron\Constants\ComparisonConstants;
use Filtron\Exceptions\QueryException;
use JetBrains\PhpStorm\ExpectedValues;

enum Comparison: string {

    case Equals = ComparisonConstants::EQUALS;
    case NotEquals = ComparisonConstants::NOT_EQUALS;
    case GreaterThan = ComparisonConstants::GREATER_THAN;
    case GreaterThanOrEqual = ComparisonConstants::GREATER_THAN_OR_EQUAL;
    case LesserThan = ComparisonConstants::LESSER_THAN;
    case LesserThanOrEqual = ComparisonConstants::LESSER_THAN_OR_EQUAL;
    case Between = ComparisonConstants::BETWEEN;
    case NotBetween = ComparisonConstants::NOT_BETWEEN;
    case Regexp = ComparisonConstants::REGEXP;
    case NotRegexp = ComparisonConstants::NOT_REGEXP;
    case In = ComparisonConstants::IN;
    case NotIn = ComparisonConstants::NOT_IN;
    case Contains = ComparisonConstants::CONTAINS;
    case NotContain = ComparisonConstants::NOT_CONTAIN;
    case StartsWith = ComparisonConstants::STARTS_WITH;
    case EndsWith = ComparisonConstants::ENDS_WITH;
    case IsNull = ComparisonConstants::IS_NULL;
    case IsNotNull = ComparisonConstants::IS_NOT_NULL;
    case IsInt = ComparisonConstants::IS_INT;
    case IsFloat = ComparisonConstants::IS_FLOAT;
    case IsNumeric = ComparisonConstants::IS_NUMERIC;
    case IsNotInt = ComparisonConstants::IS_NOT_INT;
    case IsNotFloat = ComparisonConstants::IS_NOT_FLOAT;
    case IsNotNumeric = ComparisonConstants::IS_NOT_NUMERIC;

    public static function tryFromOperator(
        #[ExpectedValues( valuesFromClass: ComparisonConstants::class )]
        string $operator
    ): ?self {
        $operator = strtoupper( trim( $operator ) );

        return match ( $operator ) {

            ComparisonConstants::EQUALS => self::Equals,
            ComparisonConstants::NOT_EQUALS, ComparisonConstants::NOT_EQUALS_ALT => self::NotEquals,

            ComparisonConstants::GREATER_THAN => self::GreaterThan,
            ComparisonConstants::GREATER_THAN_OR_EQUAL => self::GreaterThanOrEqual,

            ComparisonConstants::LESSER_THAN => self::LesserThan,
            ComparisonConstants::LESSER_THAN_OR_EQUAL => self::LesserThanOrEqual,

            ComparisonConstants::REGEXP => self::Regexp,
            ComparisonConstants::NOT_REGEXP => self::NotRegexp,

            ComparisonConstants::CONTAINS => self::Contains,
            ComparisonConstants::NOT_CONTAIN => self::NotContain,

            ComparisonConstants::IN => self::In,
            ComparisonConstants::NOT_IN => self::NotIn,

            ComparisonConstants::BETWEEN => self::Between,
            ComparisonConstants::NOT_BETWEEN => self::NotBetween,

            ComparisonConstants::STARTS_WITH => self::StartsWith,
            ComparisonConstants::ENDS_WITH => self::EndsWith,

            // Null checks
            ComparisonConstants::IS_NULL => self::IsNull,
            ComparisonConstants::IS_NOT_NULL => self::IsNotNull,

            // Number type checks
            ComparisonConstants::IS_INT => self::IsInt,
            ComparisonConstants::IS_FLOAT => self::IsFloat,
            ComparisonConstants::IS_NUMERIC => self::IsNumeric,
            ComparisonConstants::IS_NOT_INT => self::IsNotInt,
            ComparisonConstants::IS_NOT_FLOAT => self::IsNotFloat,
            ComparisonConstants::IS_NOT_NUMERIC => self::IsNotNumeric,
            default => self::tryFrom( $operator ),
        };
    }

    /**
     * @throws QueryException
     */
    public static function fromOperator(
        #[ExpectedValues( valuesFromClass: ComparisonConstants::class )]
        string $operator
    ): self {
        return self::tryFromOperator( $operator ) ?? throw QueryException::dueToUnknownOperator( $operator );
    }

    /**
     * Values comparison.
     *
     * The method return true if the values satisfy the comparison operator, otherwise false is returned.
     *
     * @throws QueryException
     */
    public function compare( mixed $subject, mixed $reference ): bool {
        $this->accept( $reference );

        return match ( $this ) {
            self::Equals => self::isSingleValue( $subject ) ? $subject === $reference : $subject === $reference,
            self::NotEquals => self::isSingleValue( $subject ) ? $subject !== $reference : $subject !== $reference,
            self::GreaterThan => $subject > $reference,
            self::GreaterThanOrEqual => $subject >= $reference,
            self::LesserThan => $subject < $reference,
            self::LesserThanOrEqual => $subject <= $reference,
            self::Between => $subject >= $reference[0] && $subject <= $reference[1],
            /* @phpstan-ignore-line */
            self::NotBetween => $subject < $reference[0] || $subject > $reference[1],
            /* @phpstan-ignore-line */
            self::In => \in_array( $subject, $reference, self::isSingleValue( $subject ) ),
            /* @phpstan-ignore-line */
            self::NotIn => ! \in_array( $subject, $reference, self::isSingleValue( $subject ) ),
            /* @phpstan-ignore-line */
            self::Regexp => \is_string( $subject ) && 1 === preg_match( $reference, $subject ),
            /* @phpstan-ignore-line */
            self::NotRegexp => \is_string( $subject ) && 1 !== preg_match( $reference, $subject ),
            /* @phpstan-ignore-line */
            self::Contains => \is_string( $subject ) && str_contains( $subject, $reference ),
            /* @phpstan-ignore-line */
            self::NotContain => \is_string( $subject ) && ! str_contains( $subject, $reference ),
            /* @phpstan-ignore-line */
            self::StartsWith => \is_string( $subject ) && str_starts_with( $subject, $reference ),
            /* @phpstan-ignore-line */
            self::EndsWith => \is_string( $subject ) && str_ends_with( $subject, $reference ),
            /* @phpstan-ignore-line */

            // Null checks
            self::IsNull => null === $subject,
            self::IsNotNull => null !== $subject,

            // Number type checks
            self::IsInt => false !== filter_var( $subject, FILTER_VALIDATE_INT ) && ! \is_bool( $subject ),
            self::IsFloat => false !== filter_var( $subject, FILTER_VALIDATE_FLOAT ) && ! \is_bool( $subject ),
            self::IsNumeric => is_numeric( $subject ) || ( \is_string( $subject ) && is_numeric( trim( $subject ) ) ),
            self::IsNotInt => false === filter_var( $subject, FILTER_VALIDATE_INT ) || \is_bool( $subject ),
            self::IsNotFloat => false === filter_var( $subject, FILTER_VALIDATE_FLOAT ) || \is_bool( $subject ),
            self::IsNotNumeric => ! ( is_numeric( $subject ) || ( \is_string( $subject ) && is_numeric( trim( $subject ) ) ) ),
        };
    }

    /**
     * Assert if the reference value can be used with the Enum operator.
     *
     * @throws QueryException
     */
    public function accept( mixed $reference ): void {
        match ( $this ) {
            self::Between,
            self::NotBetween => match ( true ) {
                ! \is_array( $reference ),
                ! array_is_list( $reference ),
                2 !== \count( $reference ) => throw QueryException::dueToInvalidBetween( $this->name ),
                default => true,
            },
            self::In,
            self::NotIn => match ( true ) {
                ! \is_array( $reference ) => throw QueryException::dueToInvalidIn( $this->name ),
                default => true,
            },
            self::Regexp,
            self::NotRegexp => match ( true ) {
                ! \is_string( $reference ),
                '' === $reference,
                false === @preg_match( $reference, '' ) => throw QueryException::dueToInvalidRegexp( $this->name ),
                default => true,
            },
            self::Contains,
            self::NotContain,
            self::StartsWith,
            self::EndsWith => match ( true ) {
                ! \is_string( $reference ),
                '' === $reference => throw QueryException::dueToInvalidContainsString( $this->name ),
                default => true,
            },
            // Type checks - no reference validation needed
            self::IsNull,
            self::IsNotNull,
            self::IsInt,
            self::IsFloat,
            self::IsNumeric,
            self::IsNotInt,
            self::IsNotFloat,
            self::IsNotNumeric,

            // Comparison operators
            self::Equals,
            self::NotEquals,
            self::GreaterThanOrEqual,
            self::GreaterThan,
            self::LesserThanOrEqual,
            self::LesserThan => true, // No validation needed
        };
    }

    private static function isSingleValue( mixed $value ): bool {
        return \is_scalar( $value ) || null === $value;
    }
}
