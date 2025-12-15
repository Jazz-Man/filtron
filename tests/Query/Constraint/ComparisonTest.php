<?php

declare( strict_types=1 );

namespace Filtron\Tests\Query\Constraint;

use Filtron\Constants\ComparisonConstants;
use Filtron\Enums\Comparison;
use Filtron\Exceptions\QueryException;

it( description: 'creates comparison from operator', closure: function ( string $operator, Comparison $expected ): void {
    expect( Comparison::fromOperator( $operator ) )->toBe( $expected );
} )->with( [
    [ComparisonConstants::EQUALS, Comparison::Equals],
    [ComparisonConstants::NOT_EQUALS, Comparison::NotEquals],
    [ComparisonConstants::NOT_EQUALS_ALT, Comparison::NotEquals],
    [ComparisonConstants::GREATER_THAN, Comparison::GreaterThan],
    [ComparisonConstants::GREATER_THAN_OR_EQUAL, Comparison::GreaterThanOrEqual],
    [ComparisonConstants::LESSER_THAN, Comparison::LesserThan],
    [ComparisonConstants::LESSER_THAN_OR_EQUAL, Comparison::LesserThanOrEqual],
    [ComparisonConstants::BETWEEN, Comparison::Between],
    [ComparisonConstants::IN, Comparison::In],
    [ComparisonConstants::NOT_IN, Comparison::NotIn],
    [ComparisonConstants::REGEXP, Comparison::Regexp],
    [ComparisonConstants::NOT_REGEXP, Comparison::NotRegexp],
    [ComparisonConstants::CONTAINS, Comparison::Contains],
    [ComparisonConstants::NOT_CONTAIN, Comparison::NotContain],
    [ComparisonConstants::STARTS_WITH, Comparison::StartsWith],
    [ComparisonConstants::ENDS_WITH, Comparison::EndsWith],
    [ComparisonConstants::IS_NULL, Comparison::IsNull],
    [ComparisonConstants::IS_NOT_NULL, Comparison::IsNotNull],
    [ComparisonConstants::IS_INT, Comparison::IsInt],
    [ComparisonConstants::IS_FLOAT, Comparison::IsFloat],
    [ComparisonConstants::IS_NUMERIC, Comparison::IsNumeric],
    [ComparisonConstants::IS_NOT_INT, Comparison::IsNotInt],
    [ComparisonConstants::IS_NOT_FLOAT, Comparison::IsNotFloat],
    [ComparisonConstants::IS_NOT_NUMERIC, Comparison::IsNotNumeric],
] );

it( description: 'throws exception for unknown operator', closure: function (): void {
    Comparison::fromOperator( 'UNKNOWN_OPERATOR' );
} )->throws( exception: QueryException::class, exceptionMessage: \sprintf( QueryException::MESSAGE_UNKNOWN_OPERATOR, 'UNKNOWN_OPERATOR' ) );

it( description: 'tries to create comparison from operator', closure: function ( string $operator, ?Comparison $expected ): void {
    expect( Comparison::tryFromOperator( $operator ) )->toBe( $expected );
} )->with( [
    [ComparisonConstants::EQUALS, Comparison::Equals],
    [ComparisonConstants::IS_NULL, Comparison::IsNull],
    [ComparisonConstants::NOT_BETWEEN, Comparison::NotBetween],
    [ComparisonConstants::IS_NOT_NULL, Comparison::IsNotNull],
    ['UNKNOWN', null],
] );

it(
    description: 'compares values correctly',
    closure: function ( Comparison $comparison, mixed $subject, mixed $reference, bool $expected ): void {
        expect( $comparison->compare( subject: $subject, reference: $reference ) )->toBe( $expected );
    }
)->with( [
    // Equals
    [Comparison::Equals, 5, 5, true],
    [Comparison::Equals, 'test', 'test', true],
    [Comparison::Equals, 5, '5', false],

    // Not Equals
    [Comparison::NotEquals, 5, 10, true],
    [Comparison::NotEquals, 'a', 'b', true],
    [Comparison::NotEquals, 5, 5, false],

    // Greater Than
    [Comparison::GreaterThan, 10, 5, true],
    [Comparison::GreaterThan, 5, 10, false],
    [Comparison::GreaterThan, 5, 5, false],

    // Greater Than or Equal
    [Comparison::GreaterThanOrEqual, 10, 5, true],
    [Comparison::GreaterThanOrEqual, 5, 5, true],
    [Comparison::GreaterThanOrEqual, 4, 5, false],

    // Lesser Than
    [Comparison::LesserThan, 5, 10, true],
    [Comparison::LesserThan, 10, 5, false],
    [Comparison::LesserThan, 5, 5, false],

    // Lesser Than or Equal
    [Comparison::LesserThanOrEqual, 5, 10, true],
    [Comparison::LesserThanOrEqual, 5, 5, true],
    [Comparison::LesserThanOrEqual, 10, 5, false],

    // Between
    [Comparison::Between, 5, [1, 10], true],
    [Comparison::Between, 1, [1, 10], true],
    [Comparison::Between, 10, [1, 10], true],
    [Comparison::Between, 0, [1, 10], false],
    [Comparison::Between, 11, [1, 10], false],

    // Not Between
    [Comparison::NotBetween, 0, [1, 10], true],
    [Comparison::NotBetween, 11, [1, 10], true],
    [Comparison::NotBetween, 1, [1, 10], false],
    [Comparison::NotBetween, 10, [1, 10], false],
    [Comparison::NotBetween, 5, [1, 10], false],

    // In
    [Comparison::In, 'a', ['a', 'b', 'c'], true],
    [Comparison::In, 'd', ['a', 'b', 'c'], false],

    // Not In
    [Comparison::NotIn, 'd', ['a', 'b', 'c'], true],
    [Comparison::NotIn, 'a', ['a', 'b', 'c'], false],

    // Regexp
    [Comparison::Regexp, 'hello', '/^h.*o$/', true],
    [Comparison::Regexp, 'world', '/^h.*o$/', false],

    // Not Regexp
    [Comparison::NotRegexp, 'world', '/^h.*o$/', true],
    [Comparison::NotRegexp, 'hello', '/^h.*o$/', false],

    // Contains
    [Comparison::Contains, 'hello world', 'world', true],
    [Comparison::Contains, 'hello', 'world', false],

    // Not Contain
    [Comparison::NotContain, 'hello', 'world', true],
    [Comparison::NotContain, 'hello world', 'world', false],

    // Number type checks - Integer
    [Comparison::IsInt, 42, null, true],
    [Comparison::IsInt, '42', null, true],
    [Comparison::IsInt, 42.0, null, true],
    [Comparison::IsInt, '42.0', null, false],
    [Comparison::IsInt, '042', null, false],
    [Comparison::IsInt, true, null, false],
    [Comparison::IsInt, false, null, false],
    [Comparison::IsInt, null, null, false],

    // Float checks
    [Comparison::IsFloat, 42.5, null, true],
    [Comparison::IsFloat, '42.5', null, true],
    [Comparison::IsFloat, 42, null, true],
    [Comparison::IsFloat, '42', null, true],
    [Comparison::IsFloat, '42.5.6', null, false],
    [Comparison::IsFloat, 'not a number', null, false],

    // Numeric checks
    [Comparison::IsNumeric, 42, null, true],
    [Comparison::IsNumeric, 42.5, null, true],
    [Comparison::IsNumeric, '42', null, true],
    [Comparison::IsNumeric, '42.5', null, true],
    [Comparison::IsNumeric, ' 42.5 ', null, true],
    [Comparison::IsNumeric, '1e4', null, true],
    [Comparison::IsNumeric, '0x539', null, false],
    [Comparison::IsNumeric, 'not numeric', null, false],

    // Negated number checks
    [Comparison::IsNotInt, '42.5', null, true],
    [Comparison::IsNotFloat, '42', null, false],
    [Comparison::IsNotNumeric, 'not numeric', null, true],
    [Comparison::IsNotInt, 42, null, false],
    [Comparison::IsNotFloat, 42.5, null, false],
    [Comparison::IsNotNumeric, 42, null, false],

    // Edge cases for numeric
    [Comparison::IsNumeric, '  22  ', null, true],
    [Comparison::IsNumeric, "\t22\n", null, true],
    [Comparison::IsNumeric, '1.2e3', null, true],
    [Comparison::IsNumeric, '1.2.3', null, false],
    [Comparison::IsNumeric, '', null, false],
    [Comparison::IsNumeric, ' ', null, false],
    [Comparison::IsNumeric, null, null, false],
    [Comparison::IsNumeric, true, null, false],
    [Comparison::IsNumeric, [], null, false],

    // Is Null / Is Not Null
    [Comparison::IsNull, null, null, true],
    [Comparison::IsNull, 0, null, false],
    [Comparison::IsNull, '', null, false],
    [Comparison::IsNull, 'test', null, false],
    [Comparison::IsNotNull, null, null, false],
    [Comparison::IsNotNull, 0, null, true],
    [Comparison::IsNotNull, '', null, true],
    [Comparison::IsNotNull, 'test', null, true],

    // Starts With
    [Comparison::StartsWith, 'hello world', 'hello', true],
    [Comparison::StartsWith, 'world', 'hello', false],

    // Ends With
    [Comparison::EndsWith, 'hello world', 'world', true],
    [Comparison::EndsWith, 'hello', 'world', false],
] );

it(
    description: 'validates reference values',
    closure: function ( Comparison $comparison, mixed $reference, ?string $expectedException = null ): void {
        if ( $expectedException ) {
            $this->expectException( QueryException::class );
            $this->expectExceptionMessage( $expectedException );
        }

        $comparison->accept( $reference );

        if ( ! $expectedException ) {
            $this->addToAssertionCount( 1 );
        }
    }
)->with( [
    // Valid cases
    [Comparison::Equals, 1],
    [Comparison::NotEquals, 'test'],
    [Comparison::GreaterThan, 5],
    [Comparison::GreaterThanOrEqual, 5.5],
    [Comparison::LesserThan, 10],
    [Comparison::LesserThanOrEqual, 10.5],
    [Comparison::Between, [1, 10]],
    [Comparison::NotBetween, [1, 10]],
    [Comparison::In, [1, 2, 3]],
    [Comparison::NotIn, ['a', 'b', 'c']],
    [Comparison::Regexp, '/^test$/'],
    [Comparison::NotRegexp, '/^test$/'],
    [Comparison::Contains, 'test'],
    [Comparison::NotContain, 'test'],
    [Comparison::StartsWith, 'test'],
    [Comparison::EndsWith, 'test'],

    // Invalid cases
    [
        Comparison::Between,
        'not an array',
        \sprintf( QueryException::MESSAGE_INVALID_BETWEEN, 'Between' ),
    ],
    [
        Comparison::Between,
        [1],
        \sprintf( QueryException::MESSAGE_INVALID_BETWEEN, 'Between' ),
    ],
    [
        Comparison::Between,
        [1, 2, 3],
        \sprintf( QueryException::MESSAGE_INVALID_BETWEEN, 'Between' ),
    ],
    [
        Comparison::Between,

        ['a' => 1, 'b' => 2],
        \sprintf( QueryException::MESSAGE_INVALID_BETWEEN, 'Between' ),
    ],
    [
        Comparison::In,
        'not an array',
        \sprintf( QueryException::MESSAGE_INVALID_IN, 'In' ),
    ],
    [
        Comparison::NotIn,
        'not an array',
        \sprintf( QueryException::MESSAGE_INVALID_IN, 'NotIn' ),
    ],
    [
        Comparison::Regexp,
        '',
        \sprintf( QueryException::MESSAGE_INVALID_REGEXP, 'Regexp' ),
    ],
    [
        Comparison::Regexp,
        'invalid regexp[',
        \sprintf( QueryException::MESSAGE_INVALID_REGEXP, 'Regexp' ),
    ],
    [
        Comparison::Contains,
        '',
        \sprintf( QueryException::MESSAGE_INVALID_CONTAINS_STRING, 'Contains' ),
    ],
    [
        Comparison::NotContain,
        '',
        \sprintf( QueryException::MESSAGE_INVALID_CONTAINS_STRING, 'NotContain' ),
    ],
    [
        Comparison::StartsWith,
        '',
        \sprintf( QueryException::MESSAGE_INVALID_CONTAINS_STRING, 'StartsWith' ),
    ],
    [
        Comparison::EndsWith,
        '',
        \sprintf( QueryException::MESSAGE_INVALID_CONTAINS_STRING, 'EndsWith' ),
    ],
    // Null checks - should always pass validation
    [Comparison::IsNull, null],
    [Comparison::IsNull, 'any value'],
    [Comparison::IsNotNull, null],
    [Comparison::IsNotNumeric, 'any value'],
    [Comparison::IsInt, 'any value'],
    [Comparison::IsFloat, 'any value'],
    [Comparison::IsNumeric, 'any value'],
    [Comparison::IsNotInt, 'any value'],
    [Comparison::IsNotFloat, 'any value'],
] );

it( description: 'handles different types in comparison', closure: function (): void {
    // Test type-safe comparison for Equals/NotEquals
    expect( Comparison::Equals->compare( subject: '5', reference: 5 ) )
        ->toBeFalse()
        ->and( Comparison::Equals->compare( subject: '5', reference: '5' ) )
        ->toBeTrue()
        ->and( Comparison::NotEquals->compare( subject: '5', reference: 5 ) )
        ->toBeTrue()
        ->and( Comparison::NotEquals->compare( subject: '5', reference: '6' ) )
        ->toBeTrue()
    ;
} );

it( description: 'handles edge cases for string operations', closure: function (): void {
    // Exact match
    expect( Comparison::StartsWith->compare( subject: 'test', reference: 'test' ) )
        ->toBeTrue()
        ->and( Comparison::EndsWith->compare( subject: 'test', reference: 'test' ) )
        ->toBeTrue()
    ;
} );
