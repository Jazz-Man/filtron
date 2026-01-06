<?php

declare( strict_types=1 );

namespace Filtron\Filtering;

use Filtron\Exceptions\QueryException;
use Filtron\Validation\TypeValidator;
use JetBrains\PhpStorm\ExpectedValues;

enum ComparisonEnum: string {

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

        // Handle null values for non-null-check operations - null values never match except for explicit null checks
        if ( null === $subject && ! \in_array( $this, [self::IsNull, self::IsNotNull, self::IsInt, self::IsFloat, self::IsNumeric, self::IsNotInt, self::IsNotFloat, self::IsNotNumeric], true ) ) {
            return false;
        }

        // For type checking operations, null is not any type
        if ( null === $subject && \in_array( $this, [self::IsInt, self::IsFloat, self::IsNumeric], true ) ) {
            return false; // null is not any type
        }

        if ( null === $subject && \in_array( $this, [self::IsNotInt, self::IsNotFloat, self::IsNotNumeric], true ) ) {
            return true; // null is not any of these types
        }

        return match ( $this ) {
            self::Equals => self::isSingleValue( $subject ) ? $subject === $reference : $subject === $reference,
            self::NotEquals => self::isSingleValue( $subject ) ? $subject !== $reference : $subject !== $reference,
            self::GreaterThan => $subject > $reference,
            self::GreaterThanOrEqual => $subject >= $reference,
            self::LesserThan => $subject < $reference,
            self::LesserThanOrEqual => $subject <= $reference,
            self::Between => TypeValidator::between( $subject, $reference[0], $reference[1] ),
            /* @phpstan-ignore-line */
            self::NotBetween => ! TypeValidator::between( $subject, $reference[0], $reference[1] ),
            /* @phpstan-ignore-line */
            self::In => self::isSingleValue( $subject ) ? TypeValidator::inArrayStrict( $subject, $reference ) : TypeValidator::inArrayLoose( $subject, $reference ),
            /* @phpstan-ignore-line */
            self::NotIn => ! ( self::isSingleValue( $subject ) ? TypeValidator::inArrayStrict( $subject, $reference ) : TypeValidator::inArrayLoose( $subject, $reference ) ),
            /* @phpstan-ignore-line */
            self::Regexp => TypeValidator::matchesRegex( $subject, $reference ),
            /* @phpstan-ignore-line */
            self::NotRegexp => ! TypeValidator::matchesRegex( $subject, $reference ),
            /* @phpstan-ignore-line */
            self::Contains => TypeValidator::contains( $subject, $reference ),
            /* @phpstan-ignore-line */
            self::NotContain => ! TypeValidator::contains( $subject, $reference ),
            /* @phpstan-ignore-line */
            self::StartsWith => TypeValidator::startsWith( $subject, $reference ),
            /* @phpstan-ignore-line */
            self::EndsWith => TypeValidator::endsWith( $subject, $reference ),
            /* @phpstan-ignore-line */

            // Null checks
            self::IsNull => null === $subject,
            self::IsNotNull => null !== $subject,

            // Number type checks
            self::IsInt => TypeValidator::isInt( $subject ),
            self::IsFloat => TypeValidator::isFloat( $subject ),
            self::IsNumeric => TypeValidator::isNumeric( $subject ),
            self::IsNotInt => ! TypeValidator::isInt( $subject ),
            self::IsNotFloat => ! TypeValidator::isFloat( $subject ),
            self::IsNotNumeric => ! TypeValidator::isNumeric( $subject ),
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
            self::NotBetween => TypeValidator::isValidBetweenArray( $reference )
                || throw QueryException::dueToInvalidBetween( $this->name ),
            self::In,
            self::NotIn => \is_array( $reference )
                || throw QueryException::dueToInvalidIn( $this->name ),
            self::Regexp,
            self::NotRegexp => TypeValidator::isValidRegexPattern( $reference )
                || throw QueryException::dueToInvalidRegexp( $this->name ),
            self::Contains,
            self::NotContain,
            self::StartsWith,
            self::EndsWith => ( \is_string( $reference ) && '' !== $reference )
                || throw QueryException::dueToInvalidContainsString( $this->name ),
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
