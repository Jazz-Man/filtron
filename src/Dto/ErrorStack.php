<?php

declare(strict_types=1);

namespace Filtron\Dto;

/**
 * A collection for managing validation errors.
 */
class ErrorStack
{
    /** @var ValidationError[] */
    private array $validationErrors = [];

    /**
     * Add a validation error to the stack.
     *
     * @param ValidationError $error The validation error to add
     * @return void
     */
    public function addError(ValidationError $error): void
    {
        $this->validationErrors[] = $error;
    }

    /**
     * Add multiple validation errors to the stack.
     *
     * @param ValidationError[] $errors The validation errors to add
     * @return void
     */
    public function addErrors(array $errors): void
    {
        foreach ($errors as $error) {
            if ($error instanceof ValidationError) {
                $this->validationErrors[] = $error;
            }
        }
    }

    /**
     * Get all validation errors.
     *
     * @return ValidationError[]
     */
    public function getErrors(): array
    {
        return $this->validationErrors;
    }

    /**
     * Check if the error stack is empty.
     *
     * @return bool
     */
    public function isEmpty(): bool
    {
        return empty($this->validationErrors);
    }

    /**
     * Check if the error stack has errors.
     *
     * @return bool
     */
    public function hasErrors(): bool
    {
        return !$this->isEmpty();
    }

    /**
     * Get the total number of validation errors.
     *
     * @return int
     */
    public function count(): int
    {
        $count = 0;
        foreach ($this->validationErrors as $error) {
            $count += $error->count();
        }
        return $count;
    }

    /**
     * Clear all validation errors from the stack.
     *
     * @return void
     */
    public function clear(): void
    {
        $this->validationErrors = [];
    }

    /**
     * Get the first validation error if any exist.
     *
     * @return ValidationError|null
     */
    public function getFirstError(): ?ValidationError
    {
        return $this->validationErrors[0] ?? null;
    }

    /**
     * Get all error messages from all validation errors as a flat array.
     *
     * @return array<string>
     */
    public function getAllErrorMessages(): array
    {
        $messages = [];
        foreach ($this->validationErrors as $error) {
            $messages = array_merge($messages, $error->getErrorMessages());
        }
        return $messages;
    }
}