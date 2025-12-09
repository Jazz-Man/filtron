<?php

declare( strict_types=1 );

namespace Filtron\Serializer;

use Filtron\Attributes\MapField;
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
         * @throws ReflectionException
         */
    public static function deserialize( string $className, array $data ): object {
        try {
            $reflection = new ReflectionClass( $className );
        } catch ( ReflectionException $e ) {
            throw InvalidArgument::dueToInvalidClass( $className, $e );
        }

        $instance = $reflection->newInstanceWithoutConstructor();

        foreach ( $reflection->getProperties() as $property ) {
            $attributes = $property->getAttributes( MapField::class );

            if ( empty( $attributes ) ) {
                continue;
            }

            /** @var MapField $mapField */
            $mapField = $attributes[0]->newInstance();

            $value = self::extractValue( $data, $mapField, $property );

            $property->setValue( $instance, $value );
        }

        return $instance;
    }

    /**
     * Extract and transform value from data array.
     */
    private static function extractValue( array $data, MapField $mapField, ReflectionProperty $property ): mixed {
        // Extract value using dot notation
        $value = ValueExtractor::get( $data, $mapField->field );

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

        // Cast to property type
        return self::castValue( $value, $property );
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

        $typeName = $type->getName();

        return match ( $typeName ) {
            'int' => (int) $value,
            'float' => (float) $value,
            'string' => (string) $value,
            'bool' => (bool) $value,
            'array' => (array) $value,
            default => $value,
        };
    }
}
