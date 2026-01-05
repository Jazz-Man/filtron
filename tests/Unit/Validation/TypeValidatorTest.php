<?php

declare( strict_types=1 );

namespace Filtron\Tests\Unit\Validation;

use Filtron\Validation\TypeValidator;
use stdClass;

// Test the existing TypeValidator functionality before refactoring
test( description: 'isInt returns true for valid integers', closure: function (): void {
    expect( TypeValidator::isInt( 42 ) )
        ->toBeTrue()
        ->and( TypeValidator::isInt( 0 ) )
        ->toBeTrue()
        ->and( TypeValidator::isInt( -42 ) )
        ->toBeTrue()
        ->and( TypeValidator::isInt( '123' ) )
        ->toBeTrue()
        ->and( TypeValidator::isInt( '0' ) )
        ->toBeTrue()
        ->and( TypeValidator::isInt( '-123' ) )
        ->toBeTrue()
    ;
} );

test( description: 'isInt returns false for invalid integers', closure: function (): void {
    expect( TypeValidator::isInt( 'abc' ) )
        ->toBeFalse()
        ->and( TypeValidator::isInt( '12.3' ) )
        ->toBeFalse()
        ->and( TypeValidator::isInt( '' ) )
        ->toBeFalse()
        ->and( TypeValidator::isInt( [] ) )
        ->toBeFalse()
        ->and( TypeValidator::isInt( new stdClass() ) )
        ->toBeFalse()
        ->and( TypeValidator::isInt( true ) )
        ->toBeFalse()
        ->and( TypeValidator::isInt( false ) )
        ->toBeFalse()
    ;
} );

test( description: 'isFloat returns true for valid floats', closure: function (): void {
    expect( TypeValidator::isFloat( 42.5 ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloat( 0.0 ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloat( -42.5 ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloat( '12.3' ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloat( '0.0' ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloat( '-12.3' ) )
        ->toBeTrue()
    ;
} );

test( description: 'isFloat returns false for invalid floats', closure: function (): void {
    expect( TypeValidator::isFloat( 'abc' ) )
        ->toBeFalse()
        ->and( TypeValidator::isFloat( '12.3.4' ) )
        ->toBeFalse()
        ->and( TypeValidator::isFloat( '' ) )
        ->toBeFalse()
        ->and( TypeValidator::isFloat( [] ) )
        ->toBeFalse()
        ->and( TypeValidator::isFloat( new stdClass() ) )
        ->toBeFalse()
        ->and( TypeValidator::isFloat( true ) )
        ->toBeFalse()
        ->and( TypeValidator::isFloat( false ) )
        ->toBeFalse()
    ;
} );

test( description: 'isBool returns true for valid booleans according to FILTER_VALIDATE_BOOLEAN', closure: function (): void {
    expect( TypeValidator::isBool( true ) )
        ->toBeTrue()
        ->and( TypeValidator::isBool( false ) )
        ->toBeTrue()
        ->and( TypeValidator::isBool( 'true' ) )
        ->toBeTrue()
        ->and( TypeValidator::isBool( 'false' ) )
        ->toBeTrue()
        ->and( TypeValidator::isBool( '1' ) )
        ->toBeTrue()
        ->and( TypeValidator::isBool( '0' ) )
        ->toBeTrue()
        ->and( TypeValidator::isBool( 'yes' ) )
        ->toBeTrue()
        ->and( TypeValidator::isBool( 'no' ) )
        ->toBeTrue()
        ->and( TypeValidator::isBool( 'on' ) )
        ->toBeTrue()
        ->and( TypeValidator::isBool( 'off' ) )
        ->toBeTrue()
        ->and( TypeValidator::isBool( '' ) )
        ->toBeTrue()
        ->and( TypeValidator::isBool( 1 ) )
        ->toBeFalse()
        ->and( TypeValidator::isBool( 0 ) )
        ->toBeFalse()
    ;
    // FILTER_VALIDATE_BOOLEAN recognizes 'yes'
    // FILTER_VALIDATE_BOOLEAN recognizes 'no'
    // FILTER_VALIDATE_BOOLEAN recognizes 'on'
    // FILTER_VALIDATE_BOOLEAN recognizes 'off'
    // FILTER_VALIDATE_BOOLEAN recognizes ''
    // Non-string values need to be handled differently
    // Non-string values need to be handled differently
} );

test( description: 'isBool returns false for invalid booleans', closure: function (): void {
    expect( TypeValidator::isBool( 'maybe' ) )
        ->toBeFalse()
        ->and( TypeValidator::isBool( '2' ) )
        ->toBeFalse()
        ->and( TypeValidator::isBool( 'hello' ) )
        ->toBeFalse()
        ->and( TypeValidator::isBool( [] ) )
        ->toBeFalse()
        ->and( TypeValidator::isBool( new stdClass() ) )
        ->toBeFalse()
    ;
} );

test( description: 'isNumeric returns true for valid numeric values', closure: function (): void {
    expect( TypeValidator::isNumeric( 42 ) )
        ->toBeTrue()
        ->and( TypeValidator::isNumeric( 42.5 ) )
        ->toBeTrue()
        ->and( TypeValidator::isNumeric( '123' ) )
        ->toBeTrue()
        ->and( TypeValidator::isNumeric( '12.3' ) )
        ->toBeTrue()
        ->and( TypeValidator::isNumeric( '0' ) )
        ->toBeTrue()
        ->and( TypeValidator::isNumeric( '-42' ) )
        ->toBeTrue()
    ;
} );

test( description: 'isNumeric returns false for non-numeric values', closure: function (): void {
    expect( TypeValidator::isNumeric( 'abc' ) )
        ->toBeFalse()
        ->and( TypeValidator::isNumeric( [] ) )
        ->toBeFalse()
        ->and( TypeValidator::isNumeric( new stdClass() ) )
        ->toBeFalse()
        ->and( TypeValidator::isNumeric( true ) )
        ->toBeFalse()
        ->and( TypeValidator::isNumeric( false ) )
        ->toBeFalse()
    ;
} );

test( description: 'isString returns true for valid string values', closure: function (): void {
    expect( TypeValidator::isString( 'hello' ) )
        ->toBeTrue()
        ->and( TypeValidator::isString( 42 ) )
        ->toBeTrue()
        ->and( TypeValidator::isString( 42.5 ) )
        ->toBeTrue()
        ->and( TypeValidator::isString( 0 ) )
        ->toBeTrue()
    ;
} );

test( description: 'isString returns false for boolean values', closure: function (): void {
    expect( TypeValidator::isString( true ) )
        ->toBeFalse()
        ->and( TypeValidator::isString( false ) )
        ->toBeFalse()
    ;
} );

test( description: 'isString returns false for non-string values', closure: function (): void {
    expect( TypeValidator::isString( [] ) )
        ->toBeFalse()
        ->and( TypeValidator::isString( new stdClass() ) )
        ->toBeFalse()
    ;
} );

test( description: 'isArray returns true for arrays', closure: function (): void {
    expect( TypeValidator::isArray( [] ) )
        ->toBeTrue()
        ->and( TypeValidator::isArray( [1, 2, 3] ) )
        ->toBeTrue()
    ;
} );

test( description: 'isArray returns false for non-arrays', closure: function (): void {
    expect( TypeValidator::isArray( 'string' ) )
        ->toBeFalse()
        ->and( TypeValidator::isArray( 42 ) )
        ->toBeFalse()
        ->and( TypeValidator::isArray( new stdClass() ) )
        ->toBeFalse()
    ;
} );

test( description: 'matchesRegex returns true for matching regex', closure: function (): void {
    expect( TypeValidator::matchesRegex( subject: 'hello', pattern: '/^h/' ) )
        ->toBeTrue()
        ->and( TypeValidator::matchesRegex( subject: 'world', pattern: '/w.*d/' ) )
        ->toBeTrue()
    ;
} );

test( description: 'matchesRegex returns false for non-matching regex', closure: function (): void {
    expect( TypeValidator::matchesRegex( subject: 'hello', pattern: '/^w/' ) )
        ->toBeFalse()
        ->and( TypeValidator::matchesRegex( subject: 123, pattern: '/^h/' ) )
        ->toBeFalse()
    ;
    // Non-string should return false
} );

test( description: 'contains returns true when subject contains needle', closure: function (): void {
    expect( TypeValidator::contains( subject: 'hello world', needle: 'world' ) )
        ->toBeTrue()
        ->and( TypeValidator::contains( subject: 'hello world', needle: 'hello' ) )
        ->toBeTrue()
    ;
} );

test( description: 'contains returns false when subject does not contain needle', closure: function (): void {
    expect( TypeValidator::contains( subject: 'hello world', needle: 'universe' ) )
        ->toBeFalse()
        ->and( TypeValidator::contains( subject: 123, needle: 'hello' ) )
        ->toBeFalse()
    ;
    // Non-string should return false
} );

test( description: 'startsWith returns true when subject starts with prefix', closure: function (): void {
    expect( TypeValidator::startsWith( subject: 'hello world', prefix: 'hello' ) )
        ->toBeTrue()
        ->and( TypeValidator::startsWith( subject: 'world', prefix: 'w' ) )
        ->toBeTrue()
    ;
} );

test( description: 'startsWith returns false when subject does not start with prefix', closure: function (): void {
    expect( TypeValidator::startsWith( subject: 'hello world', prefix: 'world' ) )
        ->toBeFalse()
        ->and( TypeValidator::startsWith( subject: 123, prefix: 'h' ) )
        ->toBeFalse()
    ;
    // Non-string should return false
} );

test( description: 'endsWith returns true when subject ends with suffix', closure: function (): void {
    expect( TypeValidator::endsWith( subject: 'hello world', suffix: 'world' ) )
        ->toBeTrue()
        ->and( TypeValidator::endsWith( subject: 'hello', suffix: 'o' ) )
        ->toBeTrue()
    ;
} );

test( description: 'endsWith returns false when subject does not end with suffix', closure: function (): void {
    expect( TypeValidator::endsWith( subject: 'hello world', suffix: 'hello' ) )
        ->toBeFalse()
        ->and( TypeValidator::endsWith( subject: 123, suffix: 'o' ) )
        ->toBeFalse()
    ;
    // Non-string should return false
} );

test( description: 'inArrayStrict returns true when value is in array', closure: function (): void {
    expect( TypeValidator::inArrayStrict( subject: 'a', array: ['a', 'b', 'c'] ) )
        ->toBeTrue()
        ->and( TypeValidator::inArrayStrict( subject: 1, array: [1, 2, 3] ) )
        ->toBeTrue()
    ;
} );

test( description: 'inArrayLoose returns true when value is in array', closure: function (): void {
    expect( TypeValidator::inArrayLoose( subject: 'a', array: ['a', 'b', 'c'] ) )
        ->toBeTrue()
        ->and( TypeValidator::inArrayLoose( subject: 1, array: [1, 2, 3] ) )
        ->toBeTrue()
    ;
} );

test( description: 'inArrayStrict returns false when value is not in array', closure: function (): void {
    expect( TypeValidator::inArrayStrict( subject: 'd', array: ['a', 'b', 'c'] ) )
        ->toBeFalse()
        ->and( TypeValidator::inArrayStrict( subject: 4, array: [1, 2, 3] ) )
        ->toBeFalse()
    ;
} );

test( description: 'inArrayLoose returns false when value is not in array', closure: function (): void {
    expect( TypeValidator::inArrayLoose( subject: 'd', array: ['a', 'b', 'c'] ) )
        ->toBeFalse()
        ->and( TypeValidator::inArrayLoose( subject: 4, array: [1, 2, 3] ) )
        ->toBeFalse()
    ;
} );

test( description: 'between returns true when value is between min and max', closure: function (): void {
    expect( TypeValidator::between( subject: 5, min: 1, max: 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::between( subject: 1, min: 1, max: 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::between( subject: 10, min: 1, max: 10 ) )
        ->toBeTrue()
    ;
    // inclusive
    // inclusive
} );

test( description: 'between returns false when value is not between min and max', closure: function (): void {
    expect( TypeValidator::between( subject: 0, min: 1, max: 10 ) )
        ->toBeFalse()
        ->and( TypeValidator::between( subject: 11, min: 1, max: 10 ) )
        ->toBeFalse()
    ;
} );

test( description: 'isValidBetweenArray returns true for valid between arrays', closure: function (): void {
    expect( TypeValidator::isValidBetweenArray( [1, 10] ) )
        ->toBeTrue()
        ->and( TypeValidator::isValidBetweenArray( ['a', 'z'] ) )
        ->toBeTrue()
    ;
} );

test( description: 'isValidBetweenArray returns false for invalid between arrays', closure: function (): void {
    expect( TypeValidator::isValidBetweenArray( [1] ) )
        ->toBeFalse()
        ->and( TypeValidator::isValidBetweenArray( [1, 2, 3] ) )
        ->toBeFalse()
        ->and( TypeValidator::isValidBetweenArray( 'not array' ) )
        ->toBeFalse()
    ;
} );

test( description: 'isValidRegexPattern returns true for valid regex patterns', closure: function (): void {
    expect( TypeValidator::isValidRegexPattern( '/test/' ) )
        ->toBeTrue()
        ->and( TypeValidator::isValidRegexPattern( '/^.*$/' ) )
        ->toBeTrue()
    ;
} );

test( description: 'isValidRegexPattern returns false for invalid regex patterns', closure: function (): void {
    expect( TypeValidator::isValidRegexPattern( '' ) )
        ->toBeFalse()
        ->and( TypeValidator::isValidRegexPattern( 'not a pattern' ) )
        ->toBeFalse()
        ->and( TypeValidator::isValidRegexPattern( 123 ) )
        ->toBeFalse()
    ;
} );

test( description: 'isEmail returns true for valid emails', closure: function (): void {
    expect( TypeValidator::isEmail( 'test@example.com' ) )
        ->toBeTrue()
        ->and( TypeValidator::isEmail( 'user.name+tag@example.co.uk' ) )
        ->toBeTrue()
        ->and( TypeValidator::isEmail( 'user@sub.example.com' ) )
        ->toBeTrue()
    ;
} );

test( description: 'isEmail returns false for invalid emails', closure: function (): void {
    expect( TypeValidator::isEmail( 'invalid-email' ) )
        ->toBeFalse()
        ->and( TypeValidator::isEmail( '@example.com' ) )
        ->toBeFalse()
        ->and( TypeValidator::isEmail( 'user@' ) )
        ->toBeFalse()
        ->and( TypeValidator::isEmail( '' ) )
        ->toBeFalse()
        ->and( TypeValidator::isEmail( 123 ) )
        ->toBeFalse()
        ->and( TypeValidator::isEmail( [] ) )
        ->toBeFalse()
        ->and( TypeValidator::isEmail( new stdClass() ) )
        ->toBeFalse()
    ;
} );

test( description: 'isUrl returns true for valid URLs', closure: function (): void {
    expect( TypeValidator::isUrl( 'https://example.com' ) )
        ->toBeTrue()
        ->and( TypeValidator::isUrl( 'http://example.org' ) )
        ->toBeTrue()
        ->and( TypeValidator::isUrl( 'ftp://files.example.com' ) )
        ->toBeTrue()
    ;
} );

test( description: 'isUrl returns false for invalid URLs', closure: function (): void {
    expect( TypeValidator::isUrl( 'not-a-url' ) )
        ->toBeFalse()
        ->and( TypeValidator::isUrl( 'http://' ) )
        ->toBeFalse()
        ->and( TypeValidator::isUrl( '' ) )
        ->toBeFalse()
        ->and( TypeValidator::isUrl( 123 ) )
        ->toBeFalse()
    ;
} );

test( description: 'isIp returns true for valid IP addresses', closure: function (): void {
    expect( TypeValidator::isIp( '192.168.1.1' ) )
        ->toBeTrue()
        ->and( TypeValidator::isIp( '10.0.0.1' ) )
        ->toBeTrue()
        ->and( TypeValidator::isIp( '2001:0db8:85a3:0000:0000:8a2e:0370:7334' ) )
        ->toBeTrue()
    ;
    // IPv6
} );

test( description: 'isIp returns false for invalid IP addresses', closure: function (): void {
    expect( TypeValidator::isIp( '999.999.999.999' ) )
        ->toBeFalse()
        ->and( TypeValidator::isIp( 'invalid-ip' ) )
        ->toBeFalse()
        ->and( TypeValidator::isIp( '' ) )
        ->toBeFalse()
        ->and( TypeValidator::isIp( 123 ) )
        ->toBeFalse()
    ;
} );

test( description: 'isMac returns true for valid MAC addresses', closure: function (): void {
    expect( TypeValidator::isMac( '00:11:22:33:44:55' ) )
        ->toBeTrue()
        ->and( TypeValidator::isMac( 'aa:bb:cc:dd:ee:ff' ) )
        ->toBeTrue()
        ->and( TypeValidator::isMac( 'AA:BB:CC:DD:EE:FF' ) )
        ->toBeTrue()
    ;
} );

test( description: 'isMac returns false for invalid MAC addresses', closure: function (): void {
    expect( TypeValidator::isMac( 'invalid-mac' ) )
        ->toBeFalse()
        ->and( TypeValidator::isMac( '00:11:22:33:44' ) )
        ->toBeFalse()
        ->and( TypeValidator::isMac( '' ) )
        ->toBeFalse()
        ->and( TypeValidator::isMac( 123 ) )
        ->toBeFalse()
    ;
    // incomplete
} );

test( description: 'isRegexp returns true when value matches pattern', closure: function (): void {
    expect( TypeValidator::isRegexp( value: 'hello', pattern: '/^h/' ) )
        ->toBeTrue()
        ->and( TypeValidator::isRegexp( value: 'world', pattern: '/w.*d/' ) )
        ->toBeTrue()
    ;
} );

test( description: 'isRegexp returns false when value does not match pattern', closure: function (): void {
    expect( TypeValidator::isRegexp( value: 'hello', pattern: '/^w/' ) )
        ->toBeFalse()
        ->and( TypeValidator::isRegexp( value: 'hello', pattern: '/^w.*$/' ) )
        ->toBeFalse()
        ->and( TypeValidator::isRegexp( value: 123, pattern: '/^.*$/' ) )
        ->toBeFalse()
        ->and( TypeValidator::isRegexp( value: 'hello', pattern: '/123/' ) )
        ->toBeFalse()
    ;
    // value doesn't match pattern
    // non-string value
    // non-string pattern
} );

test( description: 'isDomain returns true for valid domain names', closure: function (): void {
    expect( TypeValidator::isDomain( 'example.com' ) )
        ->toBeTrue()
        ->and( TypeValidator::isDomain( 'sub.example.com' ) )
        ->toBeTrue()
        ->and( TypeValidator::isDomain( 'example' ) )
        ->toBeTrue()
    ;
} );

test( description: 'isDomain returns false for invalid domain names', closure: function (): void {
    expect( TypeValidator::isDomain( 'invalid domain' ) )
        ->toBeFalse()
        ->and( TypeValidator::isDomain( '' ) )
        ->toBeFalse()
        ->and( TypeValidator::isDomain( 123 ) )
        ->toBeFalse()
    ;
} );

test( description: 'isIntWithRange returns true for integers within range', closure: function (): void {
    expect( TypeValidator::isIntWithRange( value: 5, min: 1, max: 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::isIntWithRange( value: 1, min: 1, max: 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::isIntWithRange( value: 10, min: 1, max: 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::isIntWithRange( value: -5, min: -10, max: 0 ) )
        ->toBeTrue()
    ;
    // min boundary
    // max boundary
} );

test( description: 'isIntWithRange returns false for integers outside range', closure: function (): void {
    expect( TypeValidator::isIntWithRange( value: 0, min: 1, max: 10 ) )
        ->toBeFalse()
        ->and( TypeValidator::isIntWithRange( value: 11, min: 1, max: 10 ) )
        ->toBeFalse()
        ->and( TypeValidator::isIntWithRange( value: 5, max: 4 ) )
        ->toBeFalse()
        ->and( TypeValidator::isIntWithRange( value: 5, min: 6 ) )
        ->toBeFalse()
    ;
    // only max limit
    // only min limit
} );

test( description: 'isIntWithRange handles null range parameters', closure: function (): void {
    expect( TypeValidator::isIntWithRange( value: 5, max: 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::isIntWithRange( value: 15, min: 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::isIntWithRange( value: 5 ) )
        ->toBeTrue()
        ->and( TypeValidator::isIntWithRange( value: 'not_int', min: 1, max: 10 ) )
        ->toBeFalse()
    ; // no min limit
    // no max limit
    // no limits
    // not an int
} );

test( description: 'isFloatWithRange returns true for floats within range', closure: function (): void {
    expect( TypeValidator::isFloatWithRange( value: 5.5, min: 1.0, max: 10.0 ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloatWithRange( value: 1.0, min: 1.0, max: 10.0 ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloatWithRange( value: 10.0, min: 1.0, max: 10.0 ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloatWithRange( value: -5.5, min: -10.0, max: 0.0 ) )
        ->toBeTrue()
    ;
    // min boundary
    // max boundary
} );

test( description: 'isFloatWithRange returns false for floats outside range', closure: function (): void {
    expect( TypeValidator::isFloatWithRange( value: 0.5, min: 1.0, max: 10.0 ) )
        ->toBeFalse()
        ->and( TypeValidator::isFloatWithRange( value: 10.5, min: 1.0, max: 10.0 ) )
        ->toBeFalse()
        ->and( TypeValidator::isFloatWithRange( value: 5.5, max: 4.0 ) )
        ->toBeFalse()
        ->and( TypeValidator::isFloatWithRange( value: 5.5, min: 6.0 ) )
        ->toBeFalse()
    ;
    // only max limit
    // only min limit
} );

test( description: 'isFloatWithRange handles null range parameters', closure: function (): void {
    expect( TypeValidator::isFloatWithRange( value: 5.5, max: 10.0 ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloatWithRange( value: 15.5, min: 10.0 ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloatWithRange( value: 5.5 ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloatWithRange( value: 'not_float', min: 1.0, max: 10.0 ) )
        ->toBeFalse()
    ; // no min limit
    // no max limit
    // no limits
    // not a float
} );

test( description: 'between returns true when subject is between min and max (inclusive)', closure: function (): void {
    expect( TypeValidator::between( subject: 5, min: 1, max: 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::between( subject: 1, min: 1, max: 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::between( subject: 10, min: 1, max: 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::between( subject: 5.5, min: 1.0, max: 10.0 ) )
        ->toBeTrue()
        ->and( TypeValidator::between( subject: -1, min: -5, max: 5 ) )
        ->toBeTrue()
    ;
    // inclusive min
    // inclusive max
    // floats
    // negative numbers
} );

test( description: 'between returns false when subject is not between min and max', closure: function (): void {
    expect( TypeValidator::between( subject: 0, min: 1, max: 10 ) )
        ->toBeFalse()
        ->and( TypeValidator::between( subject: 11, min: 1, max: 10 ) )
        ->toBeFalse()
        ->and( TypeValidator::between( subject: 5.5, min: 6.0, max: 10.0 ) )
        ->toBeFalse()
        ->and( TypeValidator::between( subject: 'not_numeric', min: 1, max: 10 ) )
        ->toBeFalse()
    ;
    // float outside range
    // string comparison: 'not_numeric' converts to 0, so 0 is not between 1 and 10
} );

test( description: 'between handles mixed string comparisons', closure: function (): void {
    expect( TypeValidator::between( subject: 'b', min: 'a', max: 'c' ) )
        ->toBeTrue()
        ->and( TypeValidator::between( subject: 'x', min: 'a', max: 'c' ) )
        ->toBeFalse()
    ; // string comparison still works
    // string comparison still works
} );
