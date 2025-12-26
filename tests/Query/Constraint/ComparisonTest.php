<?php

declare( strict_types=1 );

namespace Filtron\Tests\Query\Constraint;

use Filtron\Constants\ComparisonConstants;
use Filtron\Enums\ComparisonEnum;
use Filtron\Exceptions\QueryException;

it( description: 'creates comparison from operator', closure: static function ( string $operator, ComparisonEnum $expected ): void {
    expect( ComparisonEnum::fromOperator( $operator ) )->toBe( $expected );
} )->with( [
    [ComparisonConstants::EQUALS, ComparisonEnum::Equals],
    [ComparisonConstants::NOT_EQUALS, ComparisonEnum::NotEquals],
    [ComparisonConstants::NOT_EQUALS_ALT, ComparisonEnum::NotEquals],
    [ComparisonConstants::GREATER_THAN, ComparisonEnum::GreaterThan],
    [ComparisonConstants::GREATER_THAN_OR_EQUAL, ComparisonEnum::GreaterThanOrEqual],
    [ComparisonConstants::LESSER_THAN, ComparisonEnum::LesserThan],
    [ComparisonConstants::LESSER_THAN_OR_EQUAL, ComparisonEnum::LesserThanOrEqual],
    [ComparisonConstants::BETWEEN, ComparisonEnum::Between],
    [ComparisonConstants::IN, ComparisonEnum::In],
    [ComparisonConstants::NOT_IN, ComparisonEnum::NotIn],
    [ComparisonConstants::REGEXP, ComparisonEnum::Regexp],
    [ComparisonConstants::NOT_REGEXP, ComparisonEnum::NotRegexp],
    [ComparisonConstants::CONTAINS, ComparisonEnum::Contains],
    [ComparisonConstants::NOT_CONTAIN, ComparisonEnum::NotContain],
    [ComparisonConstants::STARTS_WITH, ComparisonEnum::StartsWith],
    [ComparisonConstants::ENDS_WITH, ComparisonEnum::EndsWith],
    [ComparisonConstants::IS_NULL, ComparisonEnum::IsNull],
    [ComparisonConstants::IS_NOT_NULL, ComparisonEnum::IsNotNull],
    [ComparisonConstants::IS_INT, ComparisonEnum::IsInt],
    [ComparisonConstants::IS_FLOAT, ComparisonEnum::IsFloat],
    [ComparisonConstants::IS_NUMERIC, ComparisonEnum::IsNumeric],
    [ComparisonConstants::IS_NOT_INT, ComparisonEnum::IsNotInt],
    [ComparisonConstants::IS_NOT_FLOAT, ComparisonEnum::IsNotFloat],
    [ComparisonConstants::IS_NOT_NUMERIC, ComparisonEnum::IsNotNumeric],
] );

it( description: 'throws exception for unknown operator', closure: static function (): void {
    ComparisonEnum::fromOperator( 'UNKNOWN_OPERATOR' );
} )->throws( exception: QueryException::class, exceptionMessage: \sprintf( QueryException::MESSAGE_UNKNOWN_OPERATOR, 'UNKNOWN_OPERATOR' ) );

it( description: 'tries to create comparison from operator', closure: static function ( string $operator, ?ComparisonEnum $expected ): void {
    expect( ComparisonEnum::tryFromOperator( $operator ) )->toBe( $expected );
} )->with( [
    [ComparisonConstants::EQUALS, ComparisonEnum::Equals],
    [ComparisonConstants::IS_NULL, ComparisonEnum::IsNull],
    [ComparisonConstants::NOT_BETWEEN, ComparisonEnum::NotBetween],
    [ComparisonConstants::IS_NOT_NULL, ComparisonEnum::IsNotNull],
    ['UNKNOWN', null],
] );

it(
    description: 'compares values correctly',
    closure: static function ( ComparisonEnum $comparison, mixed $subject, mixed $reference, bool $expected ): void {
        expect( $comparison->compare( subject: $subject, reference: $reference ) )->toBe( $expected );
    }
)->with( [
    // Equals
    [ComparisonEnum::Equals, 5, 5, true],
    [ComparisonEnum::Equals, 'test', 'test', true],
    [ComparisonEnum::Equals, 5, '5', false],

    // Not Equals
    [ComparisonEnum::NotEquals, 5, 10, true],
    [ComparisonEnum::NotEquals, 'a', 'b', true],
    [ComparisonEnum::NotEquals, 5, 5, false],

    // Greater Than
    [ComparisonEnum::GreaterThan, 10, 5, true],
    [ComparisonEnum::GreaterThan, 5, 10, false],
    [ComparisonEnum::GreaterThan, 5, 5, false],

    // Greater Than or Equal
    [ComparisonEnum::GreaterThanOrEqual, 10, 5, true],
    [ComparisonEnum::GreaterThanOrEqual, 5, 5, true],
    [ComparisonEnum::GreaterThanOrEqual, 4, 5, false],

    // Lesser Than
    [ComparisonEnum::LesserThan, 5, 10, true],
    [ComparisonEnum::LesserThan, 10, 5, false],
    [ComparisonEnum::LesserThan, 5, 5, false],

    // Lesser Than or Equal
    [ComparisonEnum::LesserThanOrEqual, 5, 10, true],
    [ComparisonEnum::LesserThanOrEqual, 5, 5, true],
    [ComparisonEnum::LesserThanOrEqual, 10, 5, false],

    // Between
    [ComparisonEnum::Between, 5, [1, 10], true],
    [ComparisonEnum::Between, 1, [1, 10], true],
    [ComparisonEnum::Between, 10, [1, 10], true],
    [ComparisonEnum::Between, 0, [1, 10], false],
    [ComparisonEnum::Between, 11, [1, 10], false],

    // Not Between
    [ComparisonEnum::NotBetween, 0, [1, 10], true],
    [ComparisonEnum::NotBetween, 11, [1, 10], true],
    [ComparisonEnum::NotBetween, 1, [1, 10], false],
    [ComparisonEnum::NotBetween, 10, [1, 10], false],
    [ComparisonEnum::NotBetween, 5, [1, 10], false],

    // In
    [ComparisonEnum::In, 'a', ['a', 'b', 'c'], true],
    [ComparisonEnum::In, 'd', ['a', 'b', 'c'], false],

    // Not In
    [ComparisonEnum::NotIn, 'd', ['a', 'b', 'c'], true],
    [ComparisonEnum::NotIn, 'a', ['a', 'b', 'c'], false],

    // Regexp
    [ComparisonEnum::Regexp, 'hello', '/^h.*o$/', true],
    [ComparisonEnum::Regexp, 'world', '/^h.*o$/', false],

    // Not Regexp
    [ComparisonEnum::NotRegexp, 'world', '/^h.*o$/', true],
    [ComparisonEnum::NotRegexp, 'hello', '/^h.*o$/', false],

    // Contains
    [ComparisonEnum::Contains, 'hello world', 'world', true],
    [ComparisonEnum::Contains, 'hello', 'world', false],

    // Not Contain
    [ComparisonEnum::NotContain, 'hello', 'world', true],
    [ComparisonEnum::NotContain, 'hello world', 'world', false],

    // Number type checks - Integer
    [ComparisonEnum::IsInt, 42, null, true],
    [ComparisonEnum::IsInt, '42', null, true],
    [ComparisonEnum::IsInt, 42.0, null, true],
    [ComparisonEnum::IsInt, '42.0', null, false],
    [ComparisonEnum::IsInt, '042', null, false],
    [ComparisonEnum::IsInt, true, null, false],
    [ComparisonEnum::IsInt, false, null, false],
    [ComparisonEnum::IsInt, null, null, false],

    // Float checks
    [ComparisonEnum::IsFloat, 42.5, null, true],
    [ComparisonEnum::IsFloat, '42.5', null, true],
    [ComparisonEnum::IsFloat, 42, null, true],
    [ComparisonEnum::IsFloat, '42', null, true],
    [ComparisonEnum::IsFloat, '42.5.6', null, false],
    [ComparisonEnum::IsFloat, 'not a number', null, false],

    // Numeric checks
    [ComparisonEnum::IsNumeric, 42, null, true],
    [ComparisonEnum::IsNumeric, 42.5, null, true],
    [ComparisonEnum::IsNumeric, '42', null, true],
    [ComparisonEnum::IsNumeric, '42.5', null, true],
    [ComparisonEnum::IsNumeric, ' 42.5 ', null, true],
    [ComparisonEnum::IsNumeric, '1e4', null, true],
    [ComparisonEnum::IsNumeric, '0x539', null, false],
    [ComparisonEnum::IsNumeric, 'not numeric', null, false],

    // Negated number checks
    [ComparisonEnum::IsNotInt, '42.5', null, true],
    [ComparisonEnum::IsNotFloat, '42', null, false],
    [ComparisonEnum::IsNotNumeric, 'not numeric', null, true],
    [ComparisonEnum::IsNotInt, 42, null, false],
    [ComparisonEnum::IsNotFloat, 42.5, null, false],
    [ComparisonEnum::IsNotNumeric, 42, null, false],

    // Edge cases for numeric
    [ComparisonEnum::IsNumeric, '  22  ', null, true],
    [ComparisonEnum::IsNumeric, "\t22\n", null, true],
    [ComparisonEnum::IsNumeric, '1.2e3', null, true],
    [ComparisonEnum::IsNumeric, '1.2.3', null, false],
    [ComparisonEnum::IsNumeric, '', null, false],
    [ComparisonEnum::IsNumeric, ' ', null, false],
    [ComparisonEnum::IsNumeric, null, null, false],
    [ComparisonEnum::IsNumeric, true, null, false],
    [ComparisonEnum::IsNumeric, [], null, false],

    // Is Null / Is Not Null
    [ComparisonEnum::IsNull, null, null, true],
    [ComparisonEnum::IsNull, 0, null, false],
    [ComparisonEnum::IsNull, '', null, false],
    [ComparisonEnum::IsNull, 'test', null, false],
    [ComparisonEnum::IsNotNull, null, null, false],
    [ComparisonEnum::IsNotNull, 0, null, true],
    [ComparisonEnum::IsNotNull, '', null, true],
    [ComparisonEnum::IsNotNull, 'test', null, true],

    // Starts With
    [ComparisonEnum::StartsWith, 'hello world', 'hello', true],
    [ComparisonEnum::StartsWith, 'world', 'hello', false],

    // Ends With
    [ComparisonEnum::EndsWith, 'hello world', 'world', true],
    [ComparisonEnum::EndsWith, 'hello', 'world', false],
] );

it(
    description: 'validates reference values',
    closure: function ( ComparisonEnum $comparison, mixed $reference, ?string $expectedException = null ): void {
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
    [ComparisonEnum::Equals, 1],
    [ComparisonEnum::NotEquals, 'test'],
    [ComparisonEnum::GreaterThan, 5],
    [ComparisonEnum::GreaterThanOrEqual, 5.5],
    [ComparisonEnum::LesserThan, 10],
    [ComparisonEnum::LesserThanOrEqual, 10.5],
    [ComparisonEnum::Between, [1, 10]],
    [ComparisonEnum::NotBetween, [1, 10]],
    [ComparisonEnum::In, [1, 2, 3]],
    [ComparisonEnum::NotIn, ['a', 'b', 'c']],
    [ComparisonEnum::Regexp, '/^test$/'],
    [ComparisonEnum::NotRegexp, '/^test$/'],
    [ComparisonEnum::Contains, 'test'],
    [ComparisonEnum::NotContain, 'test'],
    [ComparisonEnum::StartsWith, 'test'],
    [ComparisonEnum::EndsWith, 'test'],

    // Invalid cases
    [
        ComparisonEnum::Between,
        'not an array',
        \sprintf( QueryException::MESSAGE_INVALID_BETWEEN, 'Between' ),
    ],
    [
        ComparisonEnum::Between,
        [1],
        \sprintf( QueryException::MESSAGE_INVALID_BETWEEN, 'Between' ),
    ],
    [
        ComparisonEnum::Between,
        [1, 2, 3],
        \sprintf( QueryException::MESSAGE_INVALID_BETWEEN, 'Between' ),
    ],
    [
        ComparisonEnum::Between,

        ['a' => 1, 'b' => 2],
        \sprintf( QueryException::MESSAGE_INVALID_BETWEEN, 'Between' ),
    ],
    [
        ComparisonEnum::In,
        'not an array',
        \sprintf( QueryException::MESSAGE_INVALID_IN, 'In' ),
    ],
    [
        ComparisonEnum::NotIn,
        'not an array',
        \sprintf( QueryException::MESSAGE_INVALID_IN, 'NotIn' ),
    ],
    [
        ComparisonEnum::Regexp,
        '',
        \sprintf( QueryException::MESSAGE_INVALID_REGEXP, 'Regexp' ),
    ],
    [
        ComparisonEnum::Regexp,
        'invalid regexp[',
        \sprintf( QueryException::MESSAGE_INVALID_REGEXP, 'Regexp' ),
    ],
    [
        ComparisonEnum::Contains,
        '',
        \sprintf( QueryException::MESSAGE_INVALID_CONTAINS_STRING, 'Contains' ),
    ],
    [
        ComparisonEnum::NotContain,
        '',
        \sprintf( QueryException::MESSAGE_INVALID_CONTAINS_STRING, 'NotContain' ),
    ],
    [
        ComparisonEnum::StartsWith,
        '',
        \sprintf( QueryException::MESSAGE_INVALID_CONTAINS_STRING, 'StartsWith' ),
    ],
    [
        ComparisonEnum::EndsWith,
        '',
        \sprintf( QueryException::MESSAGE_INVALID_CONTAINS_STRING, 'EndsWith' ),
    ],
    // Null checks - should always pass validation
    [ComparisonEnum::IsNull, null],
    [ComparisonEnum::IsNull, 'any value'],
    [ComparisonEnum::IsNotNull, null],
    [ComparisonEnum::IsNotNumeric, 'any value'],
    [ComparisonEnum::IsInt, 'any value'],
    [ComparisonEnum::IsFloat, 'any value'],
    [ComparisonEnum::IsNumeric, 'any value'],
    [ComparisonEnum::IsNotInt, 'any value'],
    [ComparisonEnum::IsNotFloat, 'any value'],
] );

it( description: 'handles different types in comparison', closure: static function (): void {
    // Test type-safe comparison for Equals/NotEquals
    expect( ComparisonEnum::Equals->compare( subject: '5', reference: 5 ) )
        ->toBeFalse()
        ->and( ComparisonEnum::Equals->compare( subject: '5', reference: '5' ) )
        ->toBeTrue()
        ->and( ComparisonEnum::NotEquals->compare( subject: '5', reference: 5 ) )
        ->toBeTrue()
        ->and( ComparisonEnum::NotEquals->compare( subject: '5', reference: '6' ) )
        ->toBeTrue()
    ;
} );

it( description: 'handles edge cases for string operations', closure: static function (): void {
    // Exact match
    expect( ComparisonEnum::StartsWith->compare( subject: 'test', reference: 'test' ) )
        ->toBeTrue()
        ->and( ComparisonEnum::EndsWith->compare( subject: 'test', reference: 'test' ) )
        ->toBeTrue()
    ;
} );
