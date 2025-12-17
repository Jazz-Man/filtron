<?php

declare(strict_types=1);

namespace Filtron\Dto;

use Filtron\Enums\Type;

readonly class FieldConfig
{
    /**
     * @param string $name The field name
     * @param Type|null $type The expected type for the field
     * @param callable|null $validator Custom validation function
     * @param bool $required Whether the field is required
     * @param bool $isNullable Whether the field can be null
     */
    public function __construct(
        public string $name,
        public ?Type $type = null,
        public ?callable $validator = null,
        public bool $required = false,
        public bool $isNullable = false
    ) {
    }

    /**
     * Validates a value against this field configuration.
     *
     * @param mixed $value The value to validate
     * @return array<string> List of validation errors
     */
    public function validate(mixed $value): array
    {
        $errors = [];

        // Handle null values first
        if ($value === null) {
            if ($this->required && !$this->isNullable) {
                $errors[] = "Field '{$this->name}' is required and cannot be null.";
            }
            // If nullable, no further validation needed
            if ($this->isNullable) {
                return $errors;
            }
        } else {
            // If value is not null but has type constraint
            if ($this->type !== null) {
                $typeCheckResult = $this->validateType($value);
                if ($typeCheckResult !== true) {
                    $errors[] = $typeCheckResult;
                }
            }
        }

        // Run custom validator if provided
        if ($this->validator !== null && $value !== null) {
            $validatorResult = ($this->validator)($value);
            if ($validatorResult !== true) {
                $error = is_string($validatorResult) ? $validatorResult : "Field '{$this->name}' validation failed.";
                $errors[] = $error;
            }
        }

        return $errors;
    }

    /**
     * Checks if a value is valid according to this field configuration.
     *
     * @param mixed $value The value to validate
     * @return bool Whether the value is valid
     */
    public function isValid(mixed $value): bool
    {
        return empty($this->validate($value));
    }

    /**
     * Gets validation errors for a value.
     *
     * @param mixed $value The value to validate
     * @return array<string> List of validation errors
     */
    public function getErrors(mixed $value): array
    {
        return $this->validate($value);
    }

    /**
     * Validates the type of a value.
     *
     * @param mixed $value The value to validate
     * @return bool|string True if valid, error message if invalid
     */
    private function validateType(mixed $value): bool|string
    {
        if ($this->type === null) {
            return true;
        }

        if ($this->type->validate($value)) {
            return true;
        }

        return "Field '{$this->name}' must be of type {$this->type->value}.";
    }
}