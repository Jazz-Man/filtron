<?php

declare(strict_types=1);

namespace Filtron\Dto;

/**
 * Represents the result of a validation operation.
 */
class ValidationResult
{
    /**
     * @param bool $isValid Whether the validation was successful
     * @param array<string> $errors Array of error messages if validation failed
     */
    private function __construct(
        private bool $isValid,
        private array $errors = []
    ) {
    }

    /**
     * Create a successful validation result.
     *
     * @return self
     */
    public static function success(): self
    {
        return new self(isValid: true, errors: []);
    }

    /**
     * Create a failed validation result with error messages.
     *
     * @param array<string>|string $errorMessages One or more error messages
     * @return self
     */
    public static function failure(array|string $errorMessages): self
    {
        $errors = is_string($errorMessages) ? [$errorMessages] : $errorMessages;

        return new self(isValid: false, errors: $errors);
    }

    /**
     * Check if the validation was successful.
     *
     * @return bool
     */
    public function isValid(): bool
    {
        return $this->isValid;
    }

    /**
     * Get the validation error messages.
     *
     * @return array<string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Merge this validation result with another one.
     *
     * @param ValidationResult $other The other validation result to merge with
     * @return self
     */
    public function merge(ValidationResult $other): self
    {
        if ($this->isValid && $other->isValid) {
            return self::success();
        }

        $combinedErrors = array_merge($this->errors, $other->getErrors());

        return new self(isValid: false, errors: $combinedErrors);
    }
}