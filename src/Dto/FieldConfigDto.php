<?php

declare( strict_types=1 );

namespace Filtron\Dto;

use Closure;
use Filtron\Enums\TypeEnum;
use Filtron\Support\ValueExtractor;
use InvalidArgumentException;
use JetBrains\PhpStorm\Deprecated;

final readonly class FieldConfigDto {

    public string $field;

    private ?Closure $extractCallback;

    private ?Closure $validatorCallback;

    /**
     * @param callable|Closure|null $extractCallback   Custom validation function
     * @param callable|Closure|null $validatorCallback Custom validation function
     */
    public function __construct(
        public string $name,
        ?string $field = null,
        callable|Closure|null $extractCallback = null,
        callable|Closure|null $validatorCallback = null,
        public mixed $defaultValue = null,
        public TypeEnum $type = TypeEnum::String,
        private string $fieldDataSeparator = '.',
    ) {

        if ( '' === $this->name ) {
            throw new InvalidArgumentException( 'Field name cannot be empty.' );
        }

        $this->field = null !== $field ? $field : $this->name;

        $this->validatorCallback = self::prepareClosure( $validatorCallback );

        $this->extractCallback = self::prepareClosure( $extractCallback );

    }

    public function extract( mixed $data ): mixed {

        if ( null !== $this->extractCallback && \is_callable( $this->extractCallback ) ) {
            return \call_user_func( $this->extractCallback, $data, $this );
        }

        return ValueExtractor::get(
            item: $data,
            path: $this->field,
            default: $this->defaultValue,
            separator: $this->fieldDataSeparator,
        );
    }

    /**
     * Validates a value against this field configuration.
     *
     * @param mixed $value The value to validate
     *
     * @return ValidationResult List of validation errors
     */
    public function validate( mixed $value ): ValidationResult {
        $errors = [];

        if ( null !== $this->validatorCallback && \is_callable( $this->validatorCallback ) ) {

            $validatorResult = \call_user_func( $this->validatorCallback, $value, $this );

            if ( true !== $validatorResult ) {
                $error = \is_string(
                    $validatorResult
                ) ? $validatorResult : "Field '{$this->name}' validation failed.";
                $errors[] = $error;
            }

        } else {
            $typeCheckResult = $this->validateType( $value );

            if ( true !== $typeCheckResult ) {
                $errors[] = $typeCheckResult;
            }
        }

        if ( empty( $errors ) ) {
            return ValidationResult::success();
        }

        return ValidationResult::failure( $errors );
    }

    /**
     * Validates a value against this field configuration and returns a structured result.
     *
     * @param mixed $value The value to validate
     *
     * @return ValidationResult Structured validation result
     */
    #[Deprecated( 'Use validate method instead' )]
    public function validateWithResult( mixed $value ): ValidationResult {
        $errors = $this->validate( $value );

        if ( empty( $errors ) ) {
            return ValidationResult::success();
        }

        return ValidationResult::failure( $errors );
    }

    private static function prepareClosure( callable|Closure|null $closure ): ?Closure {
        if ( null === $closure ) {
            return null;
        }

        return $closure instanceof Closure ? $closure : Closure::fromCallable( $closure );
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
