<?php

declare(strict_types=1);

namespace Filtron\Dto;

/**
 * Represents a validation error with associated object and field-specific errors.
 */
class ValidationError
{
    /**
     * @param mixed $originalObject The original object that caused the validation error
     * @param array<string, array<string>> $fieldErrors Associative array of field names to error messages
     */
    public function __construct(
        private mixed $originalObject,
        private array $fieldErrors = []  // ['fieldName' => ['error1', 'error2'], ...]
    ) {
    }

    /**
     * Get the original object that caused the validation error.
     *
     * @return mixed
     */
    public function getOriginalObject(): mixed
    {
        return $this->originalObject;
    }

    /**
     * Get the field-specific error messages.
     *
     * @return array<string, array<string>>
     */
    public function getFieldErrors(): array
    {
        return $this->fieldErrors;
    }

    /**
     * Get all error messages as a flat array.
     *
     * @return array<string>
     */
    public function getErrorMessages(): array
    {
        $messages = [];
        foreach ($this->fieldErrors as $field => $errors) {
            foreach ($errors as $error) {
                $messages[] = $error;
            }
        }
        return $messages;
    }

    /**
     * Get the total number of errors.
     *
     * @return int
     */
    public function count(): int
    {
        $count = 0;
        foreach ($this->fieldErrors as $errors) {
            $count += count($errors);
        }
        return $count;
    }

    /**
     * Check if there are any errors for a specific field.
     *
     * @param string $fieldName
     * @return bool
     */
    public function hasFieldError(string $fieldName): bool
    {
        return isset($this->fieldErrors[$fieldName]) && !empty($this->fieldErrors[$fieldName]);
    }

    /**
     * Get error messages for a specific field.
     *
     * @param string $fieldName
     * @return array<string>
     */
    public function getFieldErrorMessages(string $fieldName): array
    {
        return $this->fieldErrors[$fieldName] ?? [];
    }
}