<?php

use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\TypeEnum;

describe( 'FieldConfigDto', function (): void {
    describe( 'constructor', function (): void {
        it( 'initializes with different parameter combinations', function (
            string $name,
            ?TypeEnum $type,
            bool $required,
            bool $isNullable,
            ?callable $validator,
            array $expected
        ): void {
            $config = new FieldConfigDto(
                name: $name,
                type: $type,
                required: $required,
                isNullable: $isNullable,
                validator: $validator
            );

            expect( $config->name )
                ->toBe( $name )
                ->and( $config->type )
                ->toBe( $type )
                ->and( $config->required )
                ->toBe( $required )
                ->and( $config->isNullable )
                ->toBe( $isNullable )
                ->and( $config->getValidator() )
                ->toBe( $validator )
            ;
        } )->with( [
            'all parameters' => [
                'test_field',
                TypeEnum::String,
                true,
                false,
                static fn ( $v ) => true,
                [],
            ],
            'minimal parameters' => [
                'minimal_field',
                null,
                false,
                false,
                null,
                [],
            ],
            'some optional parameters' => [
                'partial_field',
                TypeEnum::Int,
                true,
                false,
                null,
                [],
            ],
        ] );
    } );

    describe( 'validation', function (): void {
        describe( 'type validation', function (): void {
            it( 'validates type checking', function ( TypeEnum $type, $value, bool $shouldPass ): void {
                $config = new FieldConfigDto( name: 'test_field', type: $type );
                $result = $config->validate( $value );

                if ( $shouldPass ) {
                    expect( $result )->toBeEmpty();
                } else {
                    expect( $result )->toBe( ["Field 'test_field' must be of type {$type->value}."] );
                }
            } )->with( [
                [TypeEnum::Int, 42, true],
                [TypeEnum::Int, 'not_an_int', false],
                [TypeEnum::String, 'valid string', true],
                [TypeEnum::String, 123, false],
            ] );

            it( 'runs type validation before custom validator', function (): void {
                $validator = static fn ( $v ) => true;
                $config = new FieldConfigDto(
                    name: 'typed_validated_field',
                    type: TypeEnum::Int,
                    validator: $validator
                );

                $result = $config->validate( 'not_an_int' );
                expect( $result )->toBe( ["Field 'typed_validated_field' must be of type int."] );
            } );
        } );

        describe( 'null value handling', function (): void {
            it( 'handles null values correctly', function ( bool $required, bool $isNullable, ?string $expectedError ): void {
                $config = new FieldConfigDto(
                    name: 'test_field',
                    type: TypeEnum::Int,
                    required: $required,
                    isNullable: $isNullable
                );

                $result = $config->validate( null );

                if ( null === $expectedError ) {
                    expect( $result )->toBeEmpty();
                } else {
                    expect( $result )->toBe( [$expectedError] );
                }
            } )->with( [
                'not required, not nullable' => [false, false, null],
                'not required, nullable' => [false, true, null],
                'required, not nullable' => [true, false, "Field 'test_field' is required and cannot be null."],
                'required and nullable' => [true, true, null],
            ] );
        } );

        describe( 'custom validation', function (): void {
            it( 'validates with custom validators', function ( callable $validator, $value, $expectedResult ): void {
                $config = new FieldConfigDto(
                    name: 'validated_field',
                    validator: $validator
                );

                $result = $config->validate( $value );

                if ( is_array( $expectedResult ) ) {
                    expect( $result )->toBe( $expectedResult );
                } else {
                    expect( $result )->toBeEmpty();
                }
            } )->with( [
                'validator returns true' => [
                    static fn ( $v ) => 10 < $v,
                    15,
                    true,
                ],
                'validator returns false' => [
                    static fn ( $v ) => 10 < $v,
                    5,
                    ["Field 'validated_field' validation failed."],
                ],
                'validator returns custom message' => [
                    static fn ( $v ) => 10 < $v ? true : 'Value must be greater than 10',
                    5,
                    ['Value must be greater than 10'],
                ],
            ] );
        } );

        it( 'validates with no type and no validator', function (): void {
            $config = new FieldConfigDto( name: 'any_field' );
            expect( $config->validate( 'any_value' ) )->toBeEmpty();
        } );
    } );

    it( 'maintains immutability', function (): void {
        $config = new FieldConfigDto( name: 'test_field', type: TypeEnum::String );

        expect( $config->name )->toBe( 'test_field' )
            ->and( $config->type )->toBe( TypeEnum::String )
            ->and( $config->required )->toBeFalse()
            ->and( $config->isNullable )->toBeFalse()
            ->and( $config->getValidator() )->toBeNull()
        ;
    } );
} );
