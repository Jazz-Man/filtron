<?php

namespace Filtron\Query\Constraint;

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

            ComparisonConstants::IS_NULL => self::IsNull,
            ComparisonConstants::IS_NOT_NULL => self::IsNotNull,
            default => self::tryFrom( $operator ),
        };
    }

    /**
     * @throws QueryException
     */
    public static function fromOperator( string $operator ): self {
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
            self::IsNull => null === $subject,
            self::IsNotNull => null !== $subject,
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
            self::IsNull,
            self::IsNotNull,
            self::Equals,
            self::NotEquals,
            self::GreaterThanOrEqual,
            self::GreaterThan,
            self::LesserThanOrEqual,
            self::LesserThan => true, // No validation needed for null checks
        };
    }

    private static function isSingleValue( mixed $value ): bool {
        return \is_scalar( $value ) || null === $value;
    }
}
