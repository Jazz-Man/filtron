<?php

declare( strict_types=1 );

namespace Filtron\Serializer;

use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\Exceptions\DeserializationException;
use Filtron\FieldConfig;
use Filtron\Support\ValueExtractor;
use InvalidArgumentException;
use stdClass;

/**
 * Configuration-based deserializer that creates stdClass objects.
 * Allows programmatic field definition without PHP class attributes.
 *
 * Example:
 * ```php
 * $config = [
 *     'id' => [
 *         'field' => 'user_id',
 *         'type' => 'int',
 *         'required' => true,
 *         'strict' => true,
 *         'onError' => ErrorStrategy::Throw,
 *     ],
 *     'name' => [
 *         'field' => 'user.profile.name',
 *         'type' => 'string',
 *         'trim' => true,
 *         'default' => 'Unknown',
 *     ],
 * ];
 *
 * $user = DynamicDeserializer::deserialize($data, $config);
 * // $user->id = 123
 * // $user->name = 'John'
 * ```
 */
final class DynamicDeserializer {

    /**
         * Deserialize array data to stdClass using programmatic configuration.
         *
         * @param array<string, mixed>       $data   Source data
         * @param array<string, FieldConfig> $config Field configuration map
         *
         * @throws DeserializationException
         */
    public static function deserialize( array $data, array $config ): stdClass {
        $object = new stdClass();

        foreach ( $config as $propertyName => $fieldConfig ) {
            try {
                $value = self::extractValue( data: $data, propertyName: $propertyName, fieldConfig: $fieldConfig );

                // Set property on stdClass
                $object->{$propertyName} = $value;
            } catch ( DeserializationException $e ) {
                $onError = $fieldConfig['onError'] ?? ErrorStrategy::UseDefault;

                // Handle based on error strategy
                if ( ErrorStrategy::Throw === $onError ) {
                    throw $e;
                }

                // Skip - don't set property
                if ( ErrorStrategy::Skip === $onError ) {
                    continue;
                }

                // UseDefault - already handled in extractValue
            }
        }

        return $object;
    }

    /**
     * Convert array configuration to FieldConfig instances.
     *
     * @param array<string, array{
     *     field: string,
     *     type?: string,
     *     required?: bool,
     *     strict?: bool,
     *     trim?: bool,
     *     convertEmptyToNull?: bool,
     *     default?: mixed,
     *     onError?: ErrorStrategy
     * }> $config Field configuration map
     *
     * @return array<string, FieldConfig> Array of FieldConfig instances indexed by field name
     */
    public static function convertToFieldConfigs( array $config ): array {
        $fieldConfigs = [];

        foreach ( $config as $propertyName => $fieldConfig ) {
            // Extract configuration values
            $fieldPath = $fieldConfig['field'] ?? null;
            $typeName = $fieldConfig['type'] ?? null;
            $required = $fieldConfig['required'] ?? false;
            $default = $fieldConfig['default'] ?? null;
            $errorStrategy = $fieldConfig['onError'] ?? null;

            // Convert type name to Type enum
            $type = null;

            if ( null !== $typeName ) {
                $type = Type::tryFromName( $typeName );

                if ( null === $type ) {
                    throw new InvalidArgumentException( "Invalid type name: {$typeName}" );
                }
            }

            // Create FieldConfig instance
            $fieldConfigs[$propertyName] = FieldConfig::regular(
                name: $propertyName,
                field: $fieldPath,
                type: $type,
                required: $required,
                defaultValue: $default,
                errorStrategy: $errorStrategy
            );
        }

        return $fieldConfigs;
    }

    /**
     * Extract and validate value from data array.
     *
     * @throws DeserializationException
     */
    private static function extractValue( array $data, string $propertyName, FieldConfig $fieldConfig ): mixed {
        $field = $fieldConfig['field'];
        $value = ValueExtractor::get( $data, $fieldConfig->field );

        if ( $fieldConfig->required && null === $value ) {

            if ( $fieldConfig->hasUseDefault() ) {
                return $fieldConfig->defaultValue;
            }

            throw DeserializationException::requiredFieldMissing( 'stdClass', $fieldConfig->field );
        }

        // If value is null and we have default, use it
        if ( null === $value && isset( $fieldConfig->defaultValue ) ) {
            return $fieldConfig->defaultValue;
        }

        // Apply transformations
        if ( \is_string( $value ) ) {
            if ( $fieldConfig['trim'] ?? false ) {
                $value = trim( $value );
            }

            if ( ( $fieldConfig['convertEmptyToNull'] ?? false ) && '' === $value ) {
                $value = null;
            }
        }

        // Strict type validation
        $strict = $fieldConfig['strict'] ?? false;
        $typeName = $fieldConfig['type'] ?? null;

        if ( $strict && null !== $value && null !== $typeName ) {
            $scalarType = Type::tryFromName( $typeName );

            if ( null !== $scalarType && ! $scalarType->validate( $value ) ) {

                // Type validation failed
                if ( $fieldConfig->hasUseDefault() ) {
                    return $fieldConfig->defaultValue;
                }

                throw DeserializationException::invalidType( 'stdClass', $field, $typeName, $value );
            }
        }

        // Cast to type if specified
        if ( null !== $typeName && null !== $value ) {
            $scalarType = Type::tryFromName( $typeName );

            return $scalarType?->cast( $value ) ?? $value;
        }

        return $value;
    }
}
