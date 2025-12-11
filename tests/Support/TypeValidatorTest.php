<?php

use Filtron\Support\TypeValidator;

// Test the existing TypeValidator functionality before refactoring
test( 'isInt returns true for valid integers', function (): void {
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

test( 'isInt returns false for invalid integers', function (): void {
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

test( 'isFloat returns true for valid floats', function (): void {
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

test( 'isFloat returns false for invalid floats', function (): void {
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

test( 'isBool returns true for valid booleans according to FILTER_VALIDATE_BOOLEAN', function (): void {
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

test( 'isBool returns false for invalid booleans', function (): void {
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

test( 'isNumeric returns true for valid numeric values', function (): void {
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

test( 'isNumeric returns false for non-numeric values', function (): void {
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

test( 'isString returns true for valid string values', function (): void {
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

test( 'isString returns false for boolean values', function (): void {
    expect( TypeValidator::isString( true ) )
        ->toBeFalse()
        ->and( TypeValidator::isString( false ) )
        ->toBeFalse()
    ;
} );

test( 'isString returns false for non-string values', function (): void {
    expect( TypeValidator::isString( [] ) )
        ->toBeFalse()
        ->and( TypeValidator::isString( new stdClass() ) )
        ->toBeFalse()
    ;
} );

test( 'isArray returns true for arrays', function (): void {
    expect( TypeValidator::isArray( [] ) )
        ->toBeTrue()
        ->and( TypeValidator::isArray( [1, 2, 3] ) )
        ->toBeTrue()
    ;
} );

test( 'isArray returns false for non-arrays', function (): void {
    expect( TypeValidator::isArray( 'string' ) )
        ->toBeFalse()
        ->and( TypeValidator::isArray( 42 ) )
        ->toBeFalse()
        ->and( TypeValidator::isArray( new stdClass() ) )
        ->toBeFalse()
    ;
} );

test( 'matchesRegex returns true for matching regex', function (): void {
    expect( TypeValidator::matchesRegex( 'hello', '/^h/' ) )
        ->toBeTrue()
        ->and( TypeValidator::matchesRegex( 'world', '/w.*d/' ) )
        ->toBeTrue()
    ;
} );

test( 'matchesRegex returns false for non-matching regex', function (): void {
    expect( TypeValidator::matchesRegex( 'hello', '/^w/' ) )
        ->toBeFalse()
        ->and( TypeValidator::matchesRegex( 123, '/^h/' ) )
        ->toBeFalse()
    ;
    // Non-string should return false
} );

test( 'contains returns true when subject contains needle', function (): void {
    expect( TypeValidator::contains( 'hello world', 'world' ) )
        ->toBeTrue()
        ->and( TypeValidator::contains( 'hello world', 'hello' ) )
        ->toBeTrue()
    ;
} );

test( 'contains returns false when subject does not contain needle', function (): void {
    expect( TypeValidator::contains( 'hello world', 'universe' ) )
        ->toBeFalse()
        ->and( TypeValidator::contains( 123, 'hello' ) )
        ->toBeFalse()
    ;
    // Non-string should return false
} );

test( 'startsWith returns true when subject starts with prefix', function (): void {
    expect( TypeValidator::startsWith( 'hello world', 'hello' ) )
        ->toBeTrue()
        ->and( TypeValidator::startsWith( 'world', 'w' ) )
        ->toBeTrue()
    ;
} );

test( 'startsWith returns false when subject does not start with prefix', function (): void {
    expect( TypeValidator::startsWith( 'hello world', 'world' ) )
        ->toBeFalse()
        ->and( TypeValidator::startsWith( 123, 'h' ) )
        ->toBeFalse()
    ;
    // Non-string should return false
} );

test( 'endsWith returns true when subject ends with suffix', function (): void {
    expect( TypeValidator::endsWith( 'hello world', 'world' ) )
        ->toBeTrue()
        ->and( TypeValidator::endsWith( 'hello', 'o' ) )
        ->toBeTrue()
    ;
} );

test( 'endsWith returns false when subject does not end with suffix', function (): void {
    expect( TypeValidator::endsWith( 'hello world', 'hello' ) )
        ->toBeFalse()
        ->and( TypeValidator::endsWith( 123, 'o' ) )
        ->toBeFalse()
    ;
    // Non-string should return false
} );

test( 'inArray returns true when value is in array', function (): void {
    expect( TypeValidator::inArray( 'a', ['a', 'b', 'c'] ) )
        ->toBeTrue()
        ->and( TypeValidator::inArray( 1, [1, 2, 3] ) )
        ->toBeTrue()
    ;
} );

test( 'inArray returns false when value is not in array', function (): void {
    expect( TypeValidator::inArray( 'd', ['a', 'b', 'c'] ) )
        ->toBeFalse()
        ->and( TypeValidator::inArray( 4, [1, 2, 3] ) )
        ->toBeFalse()
    ;
} );

test( 'between returns true when value is between min and max', function (): void {
    expect( TypeValidator::between( 5, 1, 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::between( 1, 1, 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::between( 10, 1, 10 ) )
        ->toBeTrue()
    ;
    // inclusive
    // inclusive
} );

test( 'between returns false when value is not between min and max', function (): void {
    expect( TypeValidator::between( 0, 1, 10 ) )
        ->toBeFalse()
        ->and( TypeValidator::between( 11, 1, 10 ) )
        ->toBeFalse()
    ;
} );

test( 'isValidBetweenArray returns true for valid between arrays', function (): void {
    expect( TypeValidator::isValidBetweenArray( [1, 10] ) )
        ->toBeTrue()
        ->and( TypeValidator::isValidBetweenArray( ['a', 'z'] ) )
        ->toBeTrue()
    ;
} );

test( 'isValidBetweenArray returns false for invalid between arrays', function (): void {
    expect( TypeValidator::isValidBetweenArray( [1] ) )
        ->toBeFalse()
        ->and( TypeValidator::isValidBetweenArray( [1, 2, 3] ) )
        ->toBeFalse()
        ->and( TypeValidator::isValidBetweenArray( 'not array' ) )
        ->toBeFalse()
    ;
} );

test( 'isValidRegexPattern returns true for valid regex patterns', function (): void {
    expect( TypeValidator::isValidRegexPattern( '/test/' ) )
        ->toBeTrue()
        ->and( TypeValidator::isValidRegexPattern( '/^.*$/' ) )
        ->toBeTrue()
    ;
} );

test( 'isValidRegexPattern returns false for invalid regex patterns', function (): void {
    expect( TypeValidator::isValidRegexPattern( '' ) )
        ->toBeFalse()
        ->and( TypeValidator::isValidRegexPattern( 'not a pattern' ) )
        ->toBeFalse()
        ->and( TypeValidator::isValidRegexPattern( 123 ) )
        ->toBeFalse()
    ;
} );

test( 'isEmail returns true for valid emails', function (): void {
    expect( TypeValidator::isEmail( 'test@example.com' ) )
        ->toBeTrue()
        ->and( TypeValidator::isEmail( 'user.name+tag@example.co.uk' ) )
        ->toBeTrue()
        ->and( TypeValidator::isEmail( 'user@sub.example.com' ) )
        ->toBeTrue()
    ;
} );

test( 'isEmail returns false for invalid emails', function (): void {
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

test( 'isUrl returns true for valid URLs', function (): void {
    expect( TypeValidator::isUrl( 'https://example.com' ) )
        ->toBeTrue()
        ->and( TypeValidator::isUrl( 'http://example.org' ) )
        ->toBeTrue()
        ->and( TypeValidator::isUrl( 'ftp://files.example.com' ) )
        ->toBeTrue()
    ;
} );

test( 'isUrl returns false for invalid URLs', function (): void {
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

test( 'isIp returns true for valid IP addresses', function (): void {
    expect( TypeValidator::isIp( '192.168.1.1' ) )
        ->toBeTrue()
        ->and( TypeValidator::isIp( '10.0.0.1' ) )
        ->toBeTrue()
        ->and( TypeValidator::isIp( '2001:0db8:85a3:0000:0000:8a2e:0370:7334' ) )
        ->toBeTrue()
    ;
    // IPv6
} );

test( 'isIp returns false for invalid IP addresses', function (): void {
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

test( 'isMac returns true for valid MAC addresses', function (): void {
    expect( TypeValidator::isMac( '00:11:22:33:44:55' ) )
        ->toBeTrue()
        ->and( TypeValidator::isMac( 'aa:bb:cc:dd:ee:ff' ) )
        ->toBeTrue()
        ->and( TypeValidator::isMac( 'AA:BB:CC:DD:EE:FF' ) )
        ->toBeTrue()
    ;
} );

test( 'isMac returns false for invalid MAC addresses', function (): void {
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

test( 'isRegexp returns true when value matches pattern', function (): void {
    expect( TypeValidator::isRegexp( 'hello', '/^h/' ) )
        ->toBeTrue()
        ->and( TypeValidator::isRegexp( 'world', '/w.*d/' ) )
        ->toBeTrue()
    ;
} );

test( 'isRegexp returns false when value does not match pattern', function (): void {
    expect( TypeValidator::isRegexp( 'hello', '/^w/' ) )
        ->toBeFalse()
        ->and( TypeValidator::isRegexp( 'hello', '/^w.*$/' ) )
        ->toBeFalse()
        ->and( TypeValidator::isRegexp( 123, '/^.*$/' ) )
        ->toBeFalse()
        ->and( TypeValidator::isRegexp( 'hello', 123 ) )
        ->toBeFalse()
    ;
    // value doesn't match pattern
    // non-string value
    // non-string pattern
} );

test( 'isDomain returns true for valid domain names', function (): void {
    expect( TypeValidator::isDomain( 'example.com' ) )
        ->toBeTrue()
        ->and( TypeValidator::isDomain( 'sub.example.com' ) )
        ->toBeTrue()
        ->and( TypeValidator::isDomain( 'example' ) )
        ->toBeTrue()
    ;
} );

test( 'isDomain returns false for invalid domain names', function (): void {
    expect( TypeValidator::isDomain( 'invalid domain' ) )
        ->toBeFalse()
        ->and( TypeValidator::isDomain( '' ) )
        ->toBeFalse()
        ->and( TypeValidator::isDomain( 123 ) )
        ->toBeFalse()
    ;
} );

test( 'isIntWithRange returns true for integers within range', function (): void {
    expect( TypeValidator::isIntWithRange( 5, 1, 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::isIntWithRange( 1, 1, 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::isIntWithRange( 10, 1, 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::isIntWithRange( -5, -10, 0 ) )
        ->toBeTrue()
    ;
    // min boundary
    // max boundary
} );

test( 'isIntWithRange returns false for integers outside range', function (): void {
    expect( TypeValidator::isIntWithRange( 0, 1, 10 ) )
        ->toBeFalse()
        ->and( TypeValidator::isIntWithRange( 11, 1, 10 ) )
        ->toBeFalse()
        ->and( TypeValidator::isIntWithRange( 5, null, 4 ) )
        ->toBeFalse()
        ->and( TypeValidator::isIntWithRange( 5, 6, null ) )
        ->toBeFalse()
    ;
    // only max limit
    // only min limit
} );

test( 'isIntWithRange handles null range parameters', function (): void {
    expect( TypeValidator::isIntWithRange( 5, null, 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::isIntWithRange( 15, 10, null ) )
        ->toBeTrue()
        ->and( TypeValidator::isIntWithRange( 5, null, null ) )
        ->toBeTrue()
        ->and( TypeValidator::isIntWithRange( 'not_int', 1, 10 ) )
        ->toBeFalse()
    ; // no min limit
    // no max limit
    // no limits
    // not an int
} );

test( 'isFloatWithRange returns true for floats within range', function (): void {
    expect( TypeValidator::isFloatWithRange( 5.5, 1.0, 10.0 ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloatWithRange( 1.0, 1.0, 10.0 ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloatWithRange( 10.0, 1.0, 10.0 ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloatWithRange( -5.5, -10.0, 0.0 ) )
        ->toBeTrue()
    ;
    // min boundary
    // max boundary
} );

test( 'isFloatWithRange returns false for floats outside range', function (): void {
    expect( TypeValidator::isFloatWithRange( 0.5, 1.0, 10.0 ) )
        ->toBeFalse()
        ->and( TypeValidator::isFloatWithRange( 10.5, 1.0, 10.0 ) )
        ->toBeFalse()
        ->and( TypeValidator::isFloatWithRange( 5.5, null, 4.0 ) )
        ->toBeFalse()
        ->and( TypeValidator::isFloatWithRange( 5.5, 6.0, null ) )
        ->toBeFalse()
    ;
    // only max limit
    // only min limit
} );

test( 'isFloatWithRange handles null range parameters', function (): void {
    expect( TypeValidator::isFloatWithRange( 5.5, null, 10.0 ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloatWithRange( 15.5, 10.0, null ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloatWithRange( 5.5, null, null ) )
        ->toBeTrue()
        ->and( TypeValidator::isFloatWithRange( 'not_float', 1.0, 10.0 ) )
        ->toBeFalse()
    ; // no min limit
    // no max limit
    // no limits
    // not a float
} );

test( 'between returns true when subject is between min and max (inclusive)', function (): void {
    expect( TypeValidator::between( 5, 1, 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::between( 1, 1, 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::between( 10, 1, 10 ) )
        ->toBeTrue()
        ->and( TypeValidator::between( 5.5, 1.0, 10.0 ) )
        ->toBeTrue()
        ->and( TypeValidator::between( -1, -5, 5 ) )
        ->toBeTrue()
    ;
    // inclusive min
    // inclusive max
    // floats
    // negative numbers
} );

test( 'between returns false when subject is not between min and max', function (): void {
    expect( TypeValidator::between( 0, 1, 10 ) )
        ->toBeFalse()
        ->and( TypeValidator::between( 11, 1, 10 ) )
        ->toBeFalse()
        ->and( TypeValidator::between( 5.5, 6.0, 10.0 ) )
        ->toBeFalse()
        ->and( TypeValidator::between( 'not_numeric', 1, 10 ) )
        ->toBeFalse()
    ;
    // float outside range
    // string comparison: 'not_numeric' converts to 0, so 0 is not between 1 and 10
} );

test( 'between handles mixed string comparisons', function (): void {
    expect( TypeValidator::between( 'b', 'a', 'c' ) )
        ->toBeTrue()
        ->and( TypeValidator::between( 'x', 'a', 'c' ) )
        ->toBeFalse()
    ; // string comparison still works
    // string comparison still works
} );
