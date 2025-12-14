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
         * @param array<string, array|FieldConfig> $config Field configuration map (supports both old array format and new FieldConfig format)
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
                // Determine the error strategy based on the config format
                $onError = null;

                if ($fieldConfig instanceof FieldConfig) {
                    $onError = $fieldConfig->errorStrategy ?? ErrorStrategy::UseDefault;
                } else {
                    $onError = $fieldConfig['onError'] ?? ErrorStrategy::UseDefault;
                }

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
     * @param array|FieldConfig $fieldConfig Field configuration (supports both old array format and new FieldConfig format)
     * @throws DeserializationException
     */
    private static function extractValue( array $data, string $propertyName, array|FieldConfig $fieldConfig ): mixed {
        // Determine the field path based on the config format
        $fieldPath = null;
        $isRequired = false;
        $defaultValue = null;
        $type = null;
        $trim = false;
        $convertEmptyToNull = false;
        $strict = false;

        if ($fieldConfig instanceof FieldConfig) {
            $fieldPath = $fieldConfig->field;
            $isRequired = $fieldConfig->required;
            $defaultValue = $fieldConfig->defaultValue;
            $type = $fieldConfig->type;
            $trim = $fieldConfig->trim;
            $convertEmptyToNull = $fieldConfig->convertEmptyToNull;
            $strict = $fieldConfig->strict;
        } else {
            $fieldPath = $fieldConfig['field'] ?? $propertyName;
            $isRequired = $fieldConfig['required'] ?? false;
            $defaultValue = $fieldConfig['default'] ?? null;
            $type = $fieldConfig['type'] ?? null;
            $trim = $fieldConfig['trim'] ?? false;
            $convertEmptyToNull = $fieldConfig['convertEmptyToNull'] ?? false;
            $strict = $fieldConfig['strict'] ?? false;
        }

        $value = ValueExtractor::get( $data, $fieldPath );

        if ( $isRequired && null === $value ) {
            if ((is_object($fieldConfig) && $fieldConfig->hasUseDefault()) ||
                (is_array($fieldConfig) && isset($fieldConfig['default']))) {
                return $defaultValue;
            }

            throw DeserializationException::requiredFieldMissing( 'stdClass', $fieldPath );
        }

        // If value is null and we have default, use it
        if ( null === $value && null !== $defaultValue ) {
            return $defaultValue;
        }

        // Apply transformations
        if ( \is_string( $value ) ) {
            if ( $trim ) {
                $value = trim( $value );
            }

            if ( $convertEmptyToNull && '' === $value ) {
                $value = null;
            }
        }

        // Strict type validation
        if ( $strict && null !== $value && null !== $type ) {
            $scalarType = $type instanceof Type ? $type : Type::tryFromName($type);

            if ( $scalarType !== null && ! $scalarType->validate( $value ) ) {
                if ((is_object($fieldConfig) && $fieldConfig->hasUseDefault()) ||
                    (is_array($fieldConfig) && isset($fieldConfig['default']))) {
                    return $defaultValue;
                }

                throw DeserializationException::invalidType( 'stdClass', $fieldPath, $type, $value );
            }
        }

        // Cast to type if specified
        if ( null !== $type && null !== $value ) {
            $scalarType = $type instanceof Type ? $type : Type::tryFromName($type);

            return $scalarType?->cast( $value ) ?? $value;
        }

        return $value;
    }
}
