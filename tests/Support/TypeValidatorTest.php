<?php

use Filtron\Support\TypeValidator;

// Test the existing TypeValidator functionality before refactoring
test('isInt returns true for valid integers', function () {
    expect(TypeValidator::isInt(42))->toBeTrue();
    expect(TypeValidator::isInt(0))->toBeTrue();
    expect(TypeValidator::isInt(-42))->toBeTrue();
    expect(TypeValidator::isInt('123'))->toBeTrue();
    expect(TypeValidator::isInt('0'))->toBeTrue();
    expect(TypeValidator::isInt('-123'))->toBeTrue();
});

test('isInt returns false for invalid integers', function () {
    expect(TypeValidator::isInt('abc'))->toBeFalse();
    expect(TypeValidator::isInt('12.3'))->toBeFalse();
    expect(TypeValidator::isInt(''))->toBeFalse();
    expect(TypeValidator::isInt([]))->toBeFalse();
    expect(TypeValidator::isInt(new stdClass()))->toBeFalse();
    expect(TypeValidator::isInt(true))->toBeFalse();
    expect(TypeValidator::isInt(false))->toBeFalse();
});

test('isFloat returns true for valid floats', function () {
    expect(TypeValidator::isFloat(42.5))->toBeTrue();
    expect(TypeValidator::isFloat(0.0))->toBeTrue();
    expect(TypeValidator::isFloat(-42.5))->toBeTrue();
    expect(TypeValidator::isFloat('12.3'))->toBeTrue();
    expect(TypeValidator::isFloat('0.0'))->toBeTrue();
    expect(TypeValidator::isFloat('-12.3'))->toBeTrue();
});

test('isFloat returns false for invalid floats', function () {
    expect(TypeValidator::isFloat('abc'))->toBeFalse();
    expect(TypeValidator::isFloat('12.3.4'))->toBeFalse();
    expect(TypeValidator::isFloat(''))->toBeFalse();
    expect(TypeValidator::isFloat([]))->toBeFalse();
    expect(TypeValidator::isFloat(new stdClass()))->toBeFalse();
    expect(TypeValidator::isFloat(true))->toBeFalse();
    expect(TypeValidator::isFloat(false))->toBeFalse();
});

test('isBool returns true for valid booleans according to FILTER_VALIDATE_BOOLEAN', function () {
    expect(TypeValidator::isBool(true))->toBeTrue();
    expect(TypeValidator::isBool(false))->toBeTrue();
    expect(TypeValidator::isBool('true'))->toBeTrue();
    expect(TypeValidator::isBool('false'))->toBeTrue();
    expect(TypeValidator::isBool('1'))->toBeTrue();
    expect(TypeValidator::isBool('0'))->toBeTrue();
    expect(TypeValidator::isBool('yes'))->toBeTrue();  // FILTER_VALIDATE_BOOLEAN recognizes 'yes'
    expect(TypeValidator::isBool('no'))->toBeTrue();   // FILTER_VALIDATE_BOOLEAN recognizes 'no'
    expect(TypeValidator::isBool('on'))->toBeTrue();   // FILTER_VALIDATE_BOOLEAN recognizes 'on'
    expect(TypeValidator::isBool('off'))->toBeTrue();  // FILTER_VALIDATE_BOOLEAN recognizes 'off'
    expect(TypeValidator::isBool(''))->toBeTrue();     // FILTER_VALIDATE_BOOLEAN recognizes ''
    expect(TypeValidator::isBool(1))->toBeFalse();     // Non-string values need to be handled differently
    expect(TypeValidator::isBool(0))->toBeFalse();     // Non-string values need to be handled differently
});

test('isBool returns false for invalid booleans', function () {
    expect(TypeValidator::isBool('maybe'))->toBeFalse();
    expect(TypeValidator::isBool('2'))->toBeFalse();
    expect(TypeValidator::isBool('hello'))->toBeFalse();
    expect(TypeValidator::isBool([]))->toBeFalse();
    expect(TypeValidator::isBool(new stdClass()))->toBeFalse();
});

test('isNumeric returns true for valid numeric values', function () {
    expect(TypeValidator::isNumeric(42))->toBeTrue();
    expect(TypeValidator::isNumeric(42.5))->toBeTrue();
    expect(TypeValidator::isNumeric('123'))->toBeTrue();
    expect(TypeValidator::isNumeric('12.3'))->toBeTrue();
    expect(TypeValidator::isNumeric('0'))->toBeTrue();
    expect(TypeValidator::isNumeric('-42'))->toBeTrue();
});

test('isNumeric returns false for non-numeric values', function () {
    expect(TypeValidator::isNumeric('abc'))->toBeFalse();
    expect(TypeValidator::isNumeric([]))->toBeFalse();
    expect(TypeValidator::isNumeric(new stdClass()))->toBeFalse();
    expect(TypeValidator::isNumeric(true))->toBeFalse();
    expect(TypeValidator::isNumeric(false))->toBeFalse();
});

test('isString returns true for valid string values', function () {
    expect(TypeValidator::isString('hello'))->toBeTrue();
    expect(TypeValidator::isString(42))->toBeTrue();
    expect(TypeValidator::isString(42.5))->toBeTrue();
    expect(TypeValidator::isString(0))->toBeTrue();
});

test('isString returns false for boolean values', function () {
    expect(TypeValidator::isString(true))->toBeFalse();
    expect(TypeValidator::isString(false))->toBeFalse();
});

test('isString returns false for non-string values', function () {
    expect(TypeValidator::isString([]))->toBeFalse();
    expect(TypeValidator::isString(new stdClass()))->toBeFalse();
});

test('isArray returns true for arrays', function () {
    expect(TypeValidator::isArray([]))->toBeTrue();
    expect(TypeValidator::isArray([1, 2, 3]))->toBeTrue();
});

test('isArray returns false for non-arrays', function () {
    expect(TypeValidator::isArray('string'))->toBeFalse();
    expect(TypeValidator::isArray(42))->toBeFalse();
    expect(TypeValidator::isArray(new stdClass()))->toBeFalse();
});

test('matchesRegex returns true for matching regex', function () {
    expect(TypeValidator::matchesRegex('hello', '/^h/'))->toBeTrue();
    expect(TypeValidator::matchesRegex('world', '/w.*d/'))->toBeTrue();
});

test('matchesRegex returns false for non-matching regex', function () {
    expect(TypeValidator::matchesRegex('hello', '/^w/'))->toBeFalse();
    expect(TypeValidator::matchesRegex(123, '/^h/'))->toBeFalse(); // Non-string should return false
});

test('contains returns true when subject contains needle', function () {
    expect(TypeValidator::contains('hello world', 'world'))->toBeTrue();
    expect(TypeValidator::contains('hello world', 'hello'))->toBeTrue();
});

test('contains returns false when subject does not contain needle', function () {
    expect(TypeValidator::contains('hello world', 'universe'))->toBeFalse();
    expect(TypeValidator::contains(123, 'hello'))->toBeFalse(); // Non-string should return false
});

test('startsWith returns true when subject starts with prefix', function () {
    expect(TypeValidator::startsWith('hello world', 'hello'))->toBeTrue();
    expect(TypeValidator::startsWith('world', 'w'))->toBeTrue();
});

test('startsWith returns false when subject does not start with prefix', function () {
    expect(TypeValidator::startsWith('hello world', 'world'))->toBeFalse();
    expect(TypeValidator::startsWith(123, 'h'))->toBeFalse(); // Non-string should return false
});

test('endsWith returns true when subject ends with suffix', function () {
    expect(TypeValidator::endsWith('hello world', 'world'))->toBeTrue();
    expect(TypeValidator::endsWith('hello', 'o'))->toBeTrue();
});

test('endsWith returns false when subject does not end with suffix', function () {
    expect(TypeValidator::endsWith('hello world', 'hello'))->toBeFalse();
    expect(TypeValidator::endsWith(123, 'o'))->toBeFalse(); // Non-string should return false
});

test('inArray returns true when value is in array', function () {
    expect(TypeValidator::inArray('a', ['a', 'b', 'c']))->toBeTrue();
    expect(TypeValidator::inArray(1, [1, 2, 3]))->toBeTrue();
});

test('inArray returns false when value is not in array', function () {
    expect(TypeValidator::inArray('d', ['a', 'b', 'c']))->toBeFalse();
    expect(TypeValidator::inArray(4, [1, 2, 3]))->toBeFalse();
});

test('between returns true when value is between min and max', function () {
    expect(TypeValidator::between(5, 1, 10))->toBeTrue();
    expect(TypeValidator::between(1, 1, 10))->toBeTrue(); // inclusive
    expect(TypeValidator::between(10, 1, 10))->toBeTrue(); // inclusive
});

test('between returns false when value is not between min and max', function () {
    expect(TypeValidator::between(0, 1, 10))->toBeFalse();
    expect(TypeValidator::between(11, 1, 10))->toBeFalse();
});

test('isValidBetweenArray returns true for valid between arrays', function () {
    expect(TypeValidator::isValidBetweenArray([1, 10]))->toBeTrue();
    expect(TypeValidator::isValidBetweenArray(['a', 'z']))->toBeTrue();
});

test('isValidBetweenArray returns false for invalid between arrays', function () {
    expect(TypeValidator::isValidBetweenArray([1]))->toBeFalse();
    expect(TypeValidator::isValidBetweenArray([1, 2, 3]))->toBeFalse();
    expect(TypeValidator::isValidBetweenArray('not array'))->toBeFalse();
});

test('isValidRegexPattern returns true for valid regex patterns', function () {
    expect(TypeValidator::isValidRegexPattern('/test/'))->toBeTrue();
    expect(TypeValidator::isValidRegexPattern('/^.*$/'))->toBeTrue();
});

test('isValidRegexPattern returns false for invalid regex patterns', function () {
    expect(TypeValidator::isValidRegexPattern(''))->toBeFalse();
    expect(TypeValidator::isValidRegexPattern('not a pattern'))->toBeFalse();
    expect(TypeValidator::isValidRegexPattern(123))->toBeFalse();
});

test('isEmail returns true for valid emails', function () {
    expect(TypeValidator::isEmail('test@example.com'))->toBeTrue();
    expect(TypeValidator::isEmail('user.name+tag@example.co.uk'))->toBeTrue();
    expect(TypeValidator::isEmail('user@sub.example.com'))->toBeTrue();
});

test('isEmail returns false for invalid emails', function () {
    expect(TypeValidator::isEmail('invalid-email'))->toBeFalse();
    expect(TypeValidator::isEmail('@example.com'))->toBeFalse();
    expect(TypeValidator::isEmail('user@'))->toBeFalse();
    expect(TypeValidator::isEmail(''))->toBeFalse();
    expect(TypeValidator::isEmail(123))->toBeFalse();
    expect(TypeValidator::isEmail([]))->toBeFalse();
    expect(TypeValidator::isEmail(new stdClass()))->toBeFalse();
});

test('isUrl returns true for valid URLs', function () {
    expect(TypeValidator::isUrl('https://example.com'))->toBeTrue();
    expect(TypeValidator::isUrl('http://example.org'))->toBeTrue();
    expect(TypeValidator::isUrl('ftp://files.example.com'))->toBeTrue();
});

test('isUrl returns false for invalid URLs', function () {
    expect(TypeValidator::isUrl('not-a-url'))->toBeFalse();
    expect(TypeValidator::isUrl('http://'))->toBeFalse();
    expect(TypeValidator::isUrl(''))->toBeFalse();
    expect(TypeValidator::isUrl(123))->toBeFalse();
});

test('isIp returns true for valid IP addresses', function () {
    expect(TypeValidator::isIp('192.168.1.1'))->toBeTrue();
    expect(TypeValidator::isIp('10.0.0.1'))->toBeTrue();
    expect(TypeValidator::isIp('2001:0db8:85a3:0000:0000:8a2e:0370:7334'))->toBeTrue(); // IPv6
});

test('isIp returns false for invalid IP addresses', function () {
    expect(TypeValidator::isIp('999.999.999.999'))->toBeFalse();
    expect(TypeValidator::isIp('invalid-ip'))->toBeFalse();
    expect(TypeValidator::isIp(''))->toBeFalse();
    expect(TypeValidator::isIp(123))->toBeFalse();
});

test('isMac returns true for valid MAC addresses', function () {
    expect(TypeValidator::isMac('00:11:22:33:44:55'))->toBeTrue();
    expect(TypeValidator::isMac('aa:bb:cc:dd:ee:ff'))->toBeTrue();
    expect(TypeValidator::isMac('AA:BB:CC:DD:EE:FF'))->toBeTrue();
});

test('isMac returns false for invalid MAC addresses', function () {
    expect(TypeValidator::isMac('invalid-mac'))->toBeFalse();
    expect(TypeValidator::isMac('00:11:22:33:44'))->toBeFalse(); // incomplete
    expect(TypeValidator::isMac(''))->toBeFalse();
    expect(TypeValidator::isMac(123))->toBeFalse();
});

test('isRegexp returns true when value matches pattern', function () {
    expect(TypeValidator::isRegexp('hello', '/^h/'))->toBeTrue();
    expect(TypeValidator::isRegexp('world', '/w.*d/'))->toBeTrue();
});

test('isRegexp returns false when value does not match pattern', function () {
    expect(TypeValidator::isRegexp('hello', '/^w/'))->toBeFalse();
    expect(TypeValidator::isRegexp('hello', '/^w.*$/'))->toBeFalse(); // value doesn't match pattern
    expect(TypeValidator::isRegexp(123, '/^.*$/'))->toBeFalse(); // non-string value
    expect(TypeValidator::isRegexp('hello', 123))->toBeFalse(); // non-string pattern
});

test('isDomain returns true for valid domain names', function () {
    expect(TypeValidator::isDomain('example.com'))->toBeTrue();
    expect(TypeValidator::isDomain('sub.example.com'))->toBeTrue();
    expect(TypeValidator::isDomain('example'))->toBeTrue();
});

test('isDomain returns false for invalid domain names', function () {
    expect(TypeValidator::isDomain('invalid domain'))->toBeFalse();
    expect(TypeValidator::isDomain(''))->toBeFalse();
    expect(TypeValidator::isDomain(123))->toBeFalse();
});

test('isIntWithRange returns true for integers within range', function () {
    expect(TypeValidator::isIntWithRange(5, 1, 10))->toBeTrue();
    expect(TypeValidator::isIntWithRange(1, 1, 10))->toBeTrue(); // min boundary
    expect(TypeValidator::isIntWithRange(10, 1, 10))->toBeTrue(); // max boundary
    expect(TypeValidator::isIntWithRange(-5, -10, 0))->toBeTrue();
});

test('isIntWithRange returns false for integers outside range', function () {
    expect(TypeValidator::isIntWithRange(0, 1, 10))->toBeFalse();
    expect(TypeValidator::isIntWithRange(11, 1, 10))->toBeFalse();
    expect(TypeValidator::isIntWithRange(5, null, 4))->toBeFalse(); // only max limit
    expect(TypeValidator::isIntWithRange(5, 6, null))->toBeFalse(); // only min limit
});

test('isIntWithRange handles null range parameters', function () {
    expect(TypeValidator::isIntWithRange(5, null, 10))->toBeTrue(); // no min limit
    expect(TypeValidator::isIntWithRange(15, 10, null))->toBeTrue(); // no max limit
    expect(TypeValidator::isIntWithRange(5, null, null))->toBeTrue(); // no limits
    expect(TypeValidator::isIntWithRange('not_int', 1, 10))->toBeFalse(); // not an int
});

test('isFloatWithRange returns true for floats within range', function () {
    expect(TypeValidator::isFloatWithRange(5.5, 1.0, 10.0))->toBeTrue();
    expect(TypeValidator::isFloatWithRange(1.0, 1.0, 10.0))->toBeTrue(); // min boundary
    expect(TypeValidator::isFloatWithRange(10.0, 1.0, 10.0))->toBeTrue(); // max boundary
    expect(TypeValidator::isFloatWithRange(-5.5, -10.0, 0.0))->toBeTrue();
});

test('isFloatWithRange returns false for floats outside range', function () {
    expect(TypeValidator::isFloatWithRange(0.5, 1.0, 10.0))->toBeFalse();
    expect(TypeValidator::isFloatWithRange(10.5, 1.0, 10.0))->toBeFalse();
    expect(TypeValidator::isFloatWithRange(5.5, null, 4.0))->toBeFalse(); // only max limit
    expect(TypeValidator::isFloatWithRange(5.5, 6.0, null))->toBeFalse(); // only min limit
});

test('isFloatWithRange handles null range parameters', function () {
    expect(TypeValidator::isFloatWithRange(5.5, null, 10.0))->toBeTrue(); // no min limit
    expect(TypeValidator::isFloatWithRange(15.5, 10.0, null))->toBeTrue(); // no max limit
    expect(TypeValidator::isFloatWithRange(5.5, null, null))->toBeTrue(); // no limits
    expect(TypeValidator::isFloatWithRange('not_float', 1.0, 10.0))->toBeFalse(); // not a float
});

test('between returns true when subject is between min and max (inclusive)', function () {
    expect(TypeValidator::between(5, 1, 10))->toBeTrue();
    expect(TypeValidator::between(1, 1, 10))->toBeTrue(); // inclusive min
    expect(TypeValidator::between(10, 1, 10))->toBeTrue(); // inclusive max
    expect(TypeValidator::between(5.5, 1.0, 10.0))->toBeTrue(); // floats
    expect(TypeValidator::between(-1, -5, 5))->toBeTrue(); // negative numbers
});

test('between returns false when subject is not between min and max', function () {
    expect(TypeValidator::between(0, 1, 10))->toBeFalse();
    expect(TypeValidator::between(11, 1, 10))->toBeFalse();
    expect(TypeValidator::between(5.5, 6.0, 10.0))->toBeFalse(); // float outside range
    expect(TypeValidator::between('not_numeric', 1, 10))->toBeFalse(); // string comparison: 'not_numeric' converts to 0, so 0 is not between 1 and 10
});

test('between handles mixed string comparisons', function () {
    expect(TypeValidator::between('b', 'a', 'c'))->toBeTrue(); // string comparison still works
    expect(TypeValidator::between('x', 'a', 'c'))->toBeFalse(); // string comparison still works
});