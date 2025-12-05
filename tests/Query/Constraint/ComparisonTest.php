<?php

namespace Filtron\Tests\Query\Constraint;

use Filtron\Exceptions\QueryException;
use Filtron\Query\Constraint\Comparison;

it('creates comparison from operator', function (string $operator, Comparison $expected): void {
    expect(Comparison::fromOperator($operator))->toBe($expected);
})->with([
    ['=', Comparison::Equals],
    ['EQ', Comparison::Equals],
    ['!=', Comparison::NotEquals],
    ['<>', Comparison::NotEquals],
    ['>', Comparison::GreaterThan],
    ['GT', Comparison::GreaterThan],
    ['>=', Comparison::GreaterThanOrEqual],
    ['GTE', Comparison::GreaterThanOrEqual],
    ['<', Comparison::LesserThan],
    ['LT', Comparison::LesserThan],
    ['<=', Comparison::LesserThanOrEqual],
    ['LTE', Comparison::LesserThanOrEqual],
    ['BETWEEN', Comparison::Between],
    ['IN', Comparison::In],
    ['NIN', Comparison::NotIn],
    ['REGEXP', Comparison::Regexp],
    ['NREGEXP', Comparison::NotRegexp],
    ['CONTAINS', Comparison::Contains],
    ['NCONTAIN', Comparison::NotContain],
    ['STARTS_WITH', Comparison::StartsWith],
    ['ENDS_WITH', Comparison::EndsWith],
]);

//it('throws exception for unknown operator', function (): void {
//    Comparison::fromOperator('UNKNOWN_OPERATOR');
//})->throws(QueryException::class, \sprintf(QueryException::MESSAGE_UNKNOWN_OPERATOR, 'UNKNOWN_OPERATOR'));
//
//it('tries to create comparison from operator', function (string $operator, ?Comparison $expected): void {
//    expect(Comparison::tryFromOperator($operator))->toBe($expected);
//})->with([
//    ['=', Comparison::Equals],
//    ['EQ', Comparison::Equals],
//    ['UNKNOWN', null],
//]);
//
//it(
//    'compares values correctly',
//    function (Comparison $comparison, mixed $subject, mixed $reference, bool $expected): void {
//        expect($comparison->compare($subject, $reference))->toBe($expected);
//    }
//)->with([
//    // Equals
//    [Comparison::Equals, 5, 5, true],
//    [Comparison::Equals, 'test', 'test', true],
//    [Comparison::Equals, 5, '5', false],
//
//    // Not Equals
//    [Comparison::NotEquals, 5, 10, true],
//    [Comparison::NotEquals, 'a', 'b', true],
//    [Comparison::NotEquals, 5, 5, false],
//
//    // Greater Than
//    [Comparison::GreaterThan, 10, 5, true],
//    [Comparison::GreaterThan, 5, 10, false],
//    [Comparison::GreaterThan, 5, 5, false],
//
//    // Greater Than or Equal
//    [Comparison::GreaterThanOrEqual, 10, 5, true],
//    [Comparison::GreaterThanOrEqual, 5, 5, true],
//    [Comparison::GreaterThanOrEqual, 4, 5, false],
//
//    // Lesser Than
//    [Comparison::LesserThan, 5, 10, true],
//    [Comparison::LesserThan, 10, 5, false],
//    [Comparison::LesserThan, 5, 5, false],
//
//    // Lesser Than or Equal
//    [Comparison::LesserThanOrEqual, 5, 10, true],
//    [Comparison::LesserThanOrEqual, 5, 5, true],
//    [Comparison::LesserThanOrEqual, 10, 5, false],
//
//    // Between
//    [Comparison::Between, 5, [1, 10], true],
//    [Comparison::Between, 1, [1, 10], true],
//    [Comparison::Between, 10, [1, 10], true],
//    [Comparison::Between, 0, [1, 10], false],
//    [Comparison::Between, 11, [1, 10], false],
//
//    // Not Between
//    [Comparison::NotBetween, 0, [1, 10], true],
//    [Comparison::NotBetween, 11, [1, 10], true],
//    [Comparison::NotBetween, 1, [1, 10], false],
//    [Comparison::NotBetween, 10, [1, 10], false],
//    [Comparison::NotBetween, 5, [1, 10], false],
//
//    // In
//    [Comparison::In, 'a', ['a', 'b', 'c'], true],
//    [Comparison::In, 'd', ['a', 'b', 'c'], false],
//
//    // Not In
//    [Comparison::NotIn, 'd', ['a', 'b', 'c'], true],
//    [Comparison::NotIn, 'a', ['a', 'b', 'c'], false],
//
//    // Regexp
//    [Comparison::Regexp, 'hello', '/^h.*o$/', true],
//    [Comparison::Regexp, 'world', '/^h.*o$/', false],
//
//    // Not Regexp
//    [Comparison::NotRegexp, 'world', '/^h.*o$/', true],
//    [Comparison::NotRegexp, 'hello', '/^h.*o$/', false],
//
//    // Contains
//    [Comparison::Contains, 'hello world', 'world', true],
//    [Comparison::Contains, 'hello', 'world', false],
//
//    // Not Contain
//    [Comparison::NotContain, 'hello', 'world', true],
//    [Comparison::NotContain, 'hello world', 'world', false],
//
//    // Starts With
//    [Comparison::StartsWith, 'hello world', 'hello', true],
//    [Comparison::StartsWith, 'world', 'hello', false],
//
//    // Ends With
//    [Comparison::EndsWith, 'hello world', 'world', true],
//    [Comparison::EndsWith, 'hello', 'world', false],
//]);
//
//it(
//    'validates reference values',
//    function (Comparison $comparison, mixed $reference, ?string $expectedException = null): void {
//        if ($expectedException) {
//            $this->expectException(QueryException::class);
//            $this->expectExceptionMessage($expectedException);
//        }
//
//        $comparison->accept($reference);
//
//        if ( ! $expectedException) {
//            $this->addToAssertionCount(1);
//        }
//    }
//)->with([
//    // Valid cases
//    [Comparison::Equals, 1],
//    [Comparison::NotEquals, 'test'],
//    [Comparison::GreaterThan, 5],
//    [Comparison::GreaterThanOrEqual, 5.5],
//    [Comparison::LesserThan, 10],
//    [Comparison::LesserThanOrEqual, 10.5],
//    [Comparison::Between, [1, 10]],
//    [Comparison::NotBetween, [1, 10]],
//    [Comparison::In, [1, 2, 3]],
//    [Comparison::NotIn, ['a', 'b', 'c']],
//    [Comparison::Regexp, '/^test$/'],
//    [Comparison::NotRegexp, '/^test$/'],
//    [Comparison::Contains, 'test'],
//    [Comparison::NotContain, 'test'],
//    [Comparison::StartsWith, 'test'],
//    [Comparison::EndsWith, 'test'],
//
//    // Invalid cases
//    [
//        Comparison::Between,
//        'not an array',
//        'The value used for comparison with the `Between` operator must be an list containing 2 values',
//    ],
//    [
//        Comparison::Between,
//        [1],
//        'The value used for comparison with the `Between` operator must be an list containing 2 values',
//    ],
//    [
//        Comparison::Between,
//        [1, 2, 3],
//        'The value used for comparison with the `Between` operator must be an list containing 2 values',
//    ],
//    [
//        Comparison::Between,
//        ['a' => 1, 'b' => 2],
//        'The value used for comparison with the `Between` operator must be an list containing 2 values',
//    ],
//    [Comparison::In, 'not an array', 'The value used for comparison with the `In` operator must be an array'],
//    [
//        Comparison::Regexp,
//        '',
//        'The value used for comparison with the `Regexp` operator must be a valid regular expression pattern string',
//    ],
//    [
//        Comparison::Regexp,
//        'invalid regexp[',
//        'The value used for comparison with the `Regexp` operator must be a valid regular expression pattern string',
//    ],
//    [Comparison::Contains, '', 'The value used for comparison with the `Contains` operator must be a non empty string'],
//    [
//        Comparison::NotContain,
//        '',
//        'The value used for comparison with the `NotContain` operator must be a non empty string',
//    ],
//    [
//        Comparison::StartsWith,
//        '',
//        'The value used for comparison with the `StartsWith` operator must be a non empty string',
//    ],
//    [Comparison::EndsWith, '', 'The value used for comparison with the `EndsWith` operator must be a non empty string'],
//]);
//
//it('handles different types in comparison', function (): void {
//    // Test type-safe comparison for Equals/NotEquals
//    expect(Comparison::Equals->compare('5', 5))
//        ->toBeFalse()
//        ->and(Comparison::Equals->compare('5', '5'))
//        ->toBeTrue()
//        ->and(Comparison::NotEquals->compare('5', 5))
//        ->toBeTrue()
//        ->and(Comparison::NotEquals->compare('5', '6'))
//        ->toBeTrue()
//    ;
//});
//
//it('handles edge cases for string operations', function (): void {
//    // Empty strings
//    expect(Comparison::Contains->compare('', ''))
//        ->toBeFalse()
//        ->and(Comparison::StartsWith->compare('', ''))
//        ->toBeFalse()
//        ->and(Comparison::EndsWith->compare('', ''))
//        ->toBeFalse()
//    ;
//
//    // Exact match
//    expect(Comparison::StartsWith->compare('test', 'test'))
//        ->toBeTrue()
//        ->and(Comparison::EndsWith->compare('test', 'test'))
//        ->toBeTrue()
//    ;
//});
