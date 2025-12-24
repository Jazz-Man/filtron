<?php

declare( strict_types=1 );

use Filtron\Exceptions\InvalidJsonException;
use Filtron\Filtron;

test( 'test fromJson with invalid JSON string', static function (): void {
    expect(
        static fn () => Filtron::fromJson( '{invalid: json}' )
    )->toThrow( InvalidJsonException::class );
} );

test( 'test fromJson with non-array JSON', static function (): void {
    expect(
        static fn () => Filtron::fromJson( '"just a string"' )
    )->toThrow( InvalidJsonException::class );
} );

test( 'test fromJson with number JSON', static function (): void {
    expect(
        static fn () => Filtron::fromJson( '123' )
    )->toThrow( InvalidJsonException::class );
} );

test( 'test fromJson with null JSON', static function (): void {
    expect(
        static fn () => Filtron::fromJson( 'null' )
    )->toThrow( InvalidJsonException::class );
} );
