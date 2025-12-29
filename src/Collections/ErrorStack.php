<?php

declare( strict_types=1 );

namespace Filtron\Collections;

use Filtron\Dto\ValidationError;
use JetBrains\PhpStorm\Deprecated;

/**
 * Manages a collection of ValidationError objects for centralized validation error management.
 */
#[Deprecated( "Not sure if we'll use it" )]
class ErrorStack {

    /**
     * @var ValidationError[]
     */
    private array $errors = [];

    /**
     * Add a ValidationError to the stack.
     *
     * @param ValidationError $error The validation error to add
     *
     * @return self For method chaining
     */
    public function addError( ValidationError $error ): self {
        $this->errors[] = $error;

        return $this;
    }

    /**
     * Add multiple ValidationError objects to the stack.
     *
     * @param ValidationError[] $errors Array of validation errors to add
     *
     * @return self For method chaining
     */
    public function addErrors( array $errors ): self {
        foreach ( $errors as $error ) {
            if ( $error instanceof ValidationError ) {
                $this->errors[] = $error;
            }
        }

        return $this;
    }

    /**
     * Get all validation errors in the stack.
     *
     * @return ValidationError[]
     */
    public function getErrors(): array {
        return $this->errors;
    }

    /**
     * Get all error messages from all validation errors as a flat array.
     *
     * @return array<string> Array of error messages
     */
    public function getAllErrorMessages(): array {
        $messages = [];

        foreach ( $this->errors as $error ) {
            $messages = array_merge( $messages, $error->getErrorMessages() );
        }

        return $messages;
    }

    /**
     * Check if the stack is empty.
     *
     * @return bool Whether the stack is empty
     */
    public function isEmpty(): bool {
        return empty( $this->errors );
    }

    /**
     * Check if the stack has errors.
     *
     * @return bool Whether the stack has errors
     */
    public function hasErrors(): bool {
        return ! $this->isEmpty();
    }

    /**
     * Get the count of errors in the stack.
     *
     * @return int The number of errors
     */
    public function count(): int {
        return \count( $this->errors );
    }

    /**
     * Get the first ValidationError in the stack.
     *
     * @return ValidationError|null The first error or null if no errors
     */
    public function getFirstError(): ?ValidationError {
        return $this->errors[0] ?? null;
    }

    /**
     * Clear all validation errors from the stack.
     *
     * @return self For method chaining
     */
    public function clear(): self {
        $this->errors = [];

        return $this;
    }
}
