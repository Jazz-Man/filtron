<?php

declare( strict_types=1 );

namespace Filtron\Serializer;

use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\Exceptions\DeserializationException;
use Filtron\FieldConfig;
use Filtron\Support\ValueExtractor;
use stdClass;

/**
 * Configuration-based deserializer that creates stdClass objects.
 * Allows programmatic field definition without PHP class attributes.
 *
 * Example:
 * ```php
 * $config = [
 *     'id' => new FieldConfig(
 *         name: 'id',
 *         field: 'user_id',
 *         type: Type::Int,
 *         required: true,
 *     ),
 *     'name' => new FieldConfig(
 *         name: 'name',
 *         field: 'user.profile.name',
 *         type: Type::String,
 *         trim: true,
 *         defaultValue: 'Unknown',
 *     ),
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
         * @param array<string, FieldConfig> $fieldConfigs Field configuration map
         *
         * @throws DeserializationException
         */
    public static function deserialize( array $data, array $fieldConfigs ): stdClass {
        $object = new stdClass();

        foreach ( $fieldConfigs as $propertyName => $fieldConfig ) {
            if (!$fieldConfig instanceof FieldConfig) {
                throw new DeserializationException(
                    'Configuration values must be FieldConfig instances. Invalid configuration at key "'.$propertyName.'"'
                );
            }

            try {
                $value = self::extractValue( data: $data, fieldConfig: $fieldConfig );

                // Set property on stdClass
                $object->{$fieldConfig->name} = $value;
            } catch ( DeserializationException $e ) {
                $onError = $fieldConfig->errorStrategy ?? ErrorStrategy::UseDefault;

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
     * Extract and validate value from data array.
     *
     * @param FieldConfig $fieldConfig Field configuration
     * @throws DeserializationException
     */
    private static function extractValue( array $data, FieldConfig $fieldConfig ): mixed {
        $value = ValueExtractor::get(
            item:  $data,
            path:  $fieldConfig->field,
            fieldConfig: $fieldConfig,
        );

        if ( $fieldConfig->required && null === $value ) {
            if ( $fieldConfig->hasUseDefault() ) {
                return $fieldConfig->defaultValue;
            }

            throw DeserializationException::requiredFieldMissing( 'stdClass', $fieldConfig->field );
        }

        // If value is null and we have default, use it
        if ( null === $value && $fieldConfig->hasUseDefault() ) {
            return $fieldConfig->defaultValue;
        }

        // Apply transformations
        if ( \is_string( $value ) ) {
            if ( $fieldConfig->trim ) {
                $value = trim( $value );
            }

            if ( $fieldConfig->convertEmptyToNull && '' === $value ) {
                $value = null;
            }
        }

        // Strict type validation
        if ( $fieldConfig->strict && null !== $value ) {
            
            if ( ! $fieldConfig->type->validate( $value ) ) {
                if ( $fieldConfig->hasUseDefault() ) {
                    return $fieldConfig->defaultValue;
                }

                throw DeserializationException::invalidType( 'stdClass', $fieldConfig->field, $fieldConfig->type->value, $value );
            }
        }

        // Cast to type if value is not null
        if ( null !== $value ) {
            return $fieldConfig->type->cast( $value );
        }

        return $value;
    }
}
