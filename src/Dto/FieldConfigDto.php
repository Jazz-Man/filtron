<?php

declare( strict_types=1 );

namespace Filtron\Dto;

use Closure;
use Filtron\Enums\TypeEnum;

final readonly class FieldConfigDto {

    private ?Closure $extractCallback;

    private ?Closure $validatorCallback;

    /**
     * @param callable|Closure|null $extractCallback   Custom validation function
     * @param callable|Closure|null $validatorCallback Custom validation function
     */
    public function __construct(
        public string $name,
        callable|Closure|null $extractCallback,
        callable|Closure|null $validatorCallback = null,
        public bool $required = false,
        public bool $isNullable = false,
        public TypeEnum $type = TypeEnum::String,
    ) {

        if ( null !== $validatorCallback ) {

            $this->validatorCallback = $validatorCallback instanceof Closure ? $validatorCallback : $validatorCallback( ... );

        }

        if ( null !== $extractCallback ) {
            $this->extractCallback = $extractCallback instanceof Closure ? $extractCallback : $extractCallback( ... );

        }

    }

    public function extract( mixed $object ) {

        return \call_user_func( $this->extractCallback, $object, $this );
    }

    /**
     * Validates a value against this field configuration.
     *
     * @param mixed $value The value to validate
     *
     * @return array<string> List of validation errors
     */
    public function validate( mixed $value ): array {
        $errors = [];

        // Handle null values first
        if ( null === $value ) {
            if ( $this->required && ! $this->isNullable ) {
                $errors[] = "Field '{$this->name}' is required and cannot be null.";
            }

            // If nullable, no further validation needed
            if ( $this->isNullable ) {
                return $errors;
            }
        } else {
            // If value is not null but has type constraint
            if ( null !== $this->type ) {
                $typeCheckResult = $this->validateType( $value );

                if ( true !== $typeCheckResult ) {
                    $errors[] = $typeCheckResult;
                }
            }
        }

        // Run custom validator if provided
        if ( null !== $this->validatorCallback && null !== $value ) {
            $validatorResult = ( $this->validatorCallback )( $value );

            if ( true !== $validatorResult ) {
                $error = \is_string(
                    $validatorResult
                ) ? $validatorResult : "Field '{$this->name}' validation failed.";
                $errors[] = $error;
            }
        }

        return $errors;
    }

    /**
     * Validates a value against this field configuration and returns a structured result.
     *
     * @param mixed $value The value to validate
     *
     * @return ValidationResult Structured validation result
     */
    public function validateWithResult( mixed $value ): ValidationResult {
        $errors = $this->validate( $value );

        if ( empty( $errors ) ) {
            return ValidationResult::success();
        }

        return ValidationResult::failure( $errors );
    }

    /**
     * Validates the type of a value.
     *
     * @param mixed $value The value to validate
     *
     * @return bool|string True if valid, error message if invalid
     */
    private function validateType( mixed $value ): bool|string {

        if ( $this->type->validate( $value ) ) {
            return true;
        }

        return \sprintf( "Field '%s' must be of type %s.", $this->name, $this->type->value );
    }
}
