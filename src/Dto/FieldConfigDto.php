<?php

declare( strict_types=1 );

namespace Filtron\Dto;

use Filtron\Enums\TypeEnum;
use JetBrains\PhpStorm\Deprecated;

readonly class FieldConfigDto {

    /**
         * @param callable|null $validator Custom validation function
         */
    public function __construct(
        public string $name,
        public ?TypeEnum $type = null,
        public bool $required = false,
        public bool $isNullable = false,
        private mixed $validator = null,
    ) {}

    /**
     * Get the validator callable.
     */
    public function getValidator(): ?callable {
        return $this->validator;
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
        if ( $this->getValidator() !== null && null !== $value ) {
            $validatorResult = ( $this->getValidator() )( $value );

            if ( true !== $validatorResult ) {
                $error = \is_string( $validatorResult ) ? $validatorResult : "Field '{$this->name}' validation failed.";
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
     * Checks if a value is valid according to this field configuration.
     *
     * @param mixed $value The value to validate
     *
     * @return bool Whether the value is valid
     */
    #[Deprecated( 'Use validateWithResult()->isValid() for structured validation results' )]
    public function isValid( mixed $value ): bool {
        return empty( $this->validate( $value ) );
    }

    /**
     * Checks if a value is valid according to this field configuration using structured validation result.
     *
     * @param mixed $value The value to validate
     *
     * @return bool Whether the value is valid
     */
    public function isValidWithResult( mixed $value ): bool {
        return $this->validateWithResult( $value )->isValid();
    }

    /**
     * Gets validation errors for a value.
     *
     * @param mixed $value The value to validate
     *
     * @return array<string> List of validation errors
     */
    #[Deprecated( 'Use validateWithResult() method which provides structured validation results instead' )]
    public function getErrors( mixed $value ): array {
        return $this->validate( $value );
    }

    /**
     * Validates the type of a value.
     *
     * @param mixed $value The value to validate
     *
     * @return bool|string True if valid, error message if invalid
     */
    private function validateType( mixed $value ): bool|string {
        if ( null === $this->type ) {
            return true;
        }

        if ( $this->type->validate( $value ) ) {
            return true;
        }

        return "Field '{$this->name}' must be of type {$this->type->value}.";
    }
}
