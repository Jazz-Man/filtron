<?php

declare(strict_types=1);

// Клас для представлення результату валідації
readonly class ValidationResult
{
    /**
     * @param bool $isValid Чи пройшла валідація успішно
     * @param array<string> $errors Масив повідомлень про помилки
     */
    public function __construct(
        public bool $isValid,
        public array $errors = []
    ) {
    }
    
    /**
     * Створити успішний результат валідації
     */
    public static function success(): self
    {
        return new self(true);
    }
    
    /**
     * Створити результат валідації з помилкою
     */
    public static function failure(string $errorMessage): self
    {
        return new self(false, [$errorMessage]);
    }
    
    /**
     * Об'єднати два результати валідації
     */
    public function merge(self $other): self
    {
        return new self(
            $this->isValid && $other->isValid,
            array_merge($this->errors, $other->errors)
        );
    }
}

// Клас для збору всіх помилок валідації
class ErrorStack
{
    private array $errors = [];
    
    public function addError(string $fieldName, string $errorMessage, mixed $value): void
    {
        $this->errors[] = [
            'field' => $fieldName,
            'error' => $errorMessage,
            'value' => $value,
        ];
    }
    
    public function getErrors(): array
    {
        return $this->errors;
    }
    
    public function isEmpty(): bool
    {
        return empty($this->errors);
    }
}

// Клас для валідаційного правила
readonly class ValidationRule
{
    public function __construct(
        private Closure $validator,
        private string $errorMessage
    ) {
    }
    
    public function validate(mixed $value): ValidationResult
    {
        $result = ($this->validator)($value);
        
        return $result ? ValidationResult::success() : ValidationResult::failure($this->errorMessage);
    }
}

// Клас для правил валідації поля
class ValidationRules
{
    private array $rules = [];
    
    public function addRule(callable $validator, string $errorMessage): self
    {
        $this->rules[] = new ValidationRule($validator, $errorMessage);
        
        return $this;
    }
    
    public function validate(mixed $value): ValidationResult
    {
        $result = ValidationResult::success();
        
        foreach ($this->rules as $rule) {
            $ruleResult = $rule->validate($value);
            $result     = $result->merge($ruleResult);
        }
        
        return $result;
    }
}

// Приклади використання
function example(): void
{
    // Створюємо правило валідації для електронної пошти
    $emailValidation = new ValidationRules();
    $emailValidation
        ->addRule(
            fn($value) => is_string($value),
            'Value must be a string'
        )
        ->addRule(
            fn($value) => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'Invalid email format'
        )
        ->addRule(
            fn($value) => strlen($value) <= 254,
            'Email is too long'
        )
    ;
    
    // Створюємо правило валідації для ціни
    $priceValidation = new ValidationRules();
    $priceValidation
        ->addRule(
            fn($value) => is_numeric($value),
            'Price must be a number'
        )
        ->addRule(
            fn($value) => $value >= 0,
            'Price must be non-negative'
        )
    ;
    
    // Симуляція валідації даних
    $dataSet = [
        ['email' => 'valid@example.com', 'price' => 10.99],
        ['email' => 'invalid-email', 'price' => -5],
        ['email' => '', 'price' => 'not-a-number'],
        ['email' => 'another@valid.com', 'price' => 15.50],
    ];
    
    $errorStack = new ErrorStack();
    
    foreach ($dataSet as $index => $item) {
        $emailResult = $emailValidation->validate($item['email']);
        $priceResult = $priceValidation->validate($item['price']);
        
        // Якщо є помилки, додаємо їх до стека
        if ( ! $emailResult->isValid) {
            foreach ($emailResult->errors as $error) {
                $errorStack->addError("item[$index].email", $error, $item['email']);
            }
        }
        
        if ( ! $priceResult->isValid) {
            foreach ($priceResult->errors as $error) {
                $errorStack->addError("item[$index].price", $error, $item['price']);
            }
        }
    }
    
    // Виводимо всі знайдені помилки
    if ( ! $errorStack->isEmpty()) {
        echo "Validation errors found:\n";
        foreach ($errorStack->getErrors() as $error) {
            echo "Field: {$error['field']}, Error: {$error['error']}, Value: {$error['value']}\n";
        }
    } else {
        echo "All validations passed!\n";
    }
}

example();