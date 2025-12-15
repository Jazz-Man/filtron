<?php

declare( strict_types=1 );

namespace Filtron\Serializer;

use Filtron\Attributes\MapField;
use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\Exceptions\DeserializationException;
use Filtron\Exceptions\InvalidArgument;
use Filtron\Support\ValueExtractor;
use ReflectionClass;
use ReflectionException;
use ReflectionNamedType;
use ReflectionProperty;

/**
 * Deserializes JSON/array data to strongly-typed PHP objects using MapField attributes.
 */
final class JsonDeserializer {

    /**
         * @template T of object
         *
         * @param class-string<T> $className
         *
         * @return T
         *
         * @throws InvalidArgument
         * @throws DeserializationException
         * @throws ReflectionException
         */
    public static function deserialize( string $className, array $data ): object {
        try {
            $reflection = new ReflectionClass( $className );
        } catch ( ReflectionException $e ) {
            throw InvalidArgument::dueToInvalidClass( className: $className, previous: $e );
        }

        $instance = $reflection->newInstanceWithoutConstructor();

        foreach ( $reflection->getProperties() as $property ) {
            $attributes = $property->getAttributes( MapField::class );

            if ( empty( $attributes ) ) {
                continue;
            }

            /** @var MapField $mapField */
            $mapField = $attributes[0]->newInstance();

            try {
                $value = self::extractValue(
                    data: $data,
                    mapField: $mapField,
                    property: $property,
                    className: $className
                );
                $property->setValue( objectOrValue: $instance, value: $value );
            } catch ( DeserializationException $e ) {
                // Handle based on error strategy
                if ( ErrorStrategy::Throw === $mapField->onError ) {
                    throw $e;
                }
                // Skip or UseDefault already handled in extractValue
            }
        }

        return $instance;
    }

    /**
     * Extract and transform value from data array.
     *
     * @throws DeserializationException
     */
    private static function extractValue(
        array $data,
        MapField $mapField,
        ReflectionProperty $property,
        string $className
    ): mixed {
        // Extract value using dot notation
        $value = ValueExtractor::get(
            item: $data,
            path: $mapField->field
        );

        // Check if field is required
        if ( $mapField->required && null === $value ) {
            if ( ErrorStrategy::UseDefault === $mapField->onError && null !== $mapField->default ) {
                return $mapField->default;
            }

            throw DeserializationException::requiredFieldMissing( className: $className, field: $mapField->field );
        }

        // If value is null and we have default, use it
        if ( null === $value && null !== $mapField->default ) {
            return $mapField->default;
        }

        // Apply transformations
        if ( \is_string( $value ) ) {
            if ( $mapField->trim ) {
                $value = trim( $value );
            }

            if ( $mapField->convertEmptyToNull && '' === $value ) {
                $value = null;
            }
        }

        // Strict type validation
        if ( $mapField->strict && null !== $value ) {
            $type = $property->getType();

            if ( $type instanceof ReflectionNamedType ) {
                $scalarType = Type::tryFromName( $type->getName() );

                if ( null !== $scalarType && ! $scalarType->validate( $value ) ) {
                    // Type validation failed
                    if ( ErrorStrategy::UseDefault === $mapField->onError && null !== $mapField->default ) {
                        return $mapField->default;
                    }

                    throw DeserializationException::invalidType( className: $className, field: $mapField->field, expectedType: $type->getName(), actualValue: $value );
                }
            }
        }

        // Cast to property type
        return self::castValue( value: $value, property: $property );
    }

    /**
     * Cast value to property type.
     */
    private static function castValue( mixed $value, ReflectionProperty $property ): mixed {
        $type = $property->getType();

        // If no type hint or value is null and nullable, return as is
        if ( null === $type || ( null === $value && $type->allowsNull() ) ) {
            return $value;
        }

        // Only handle named types for now (not union/intersection)
        if ( ! $type instanceof ReflectionNamedType ) {
            return $value;
        }

        $scalarType = Type::tryFromName( $type->getName() );

        return $scalarType?->cast( $value ) ?? $value;
    }
}
