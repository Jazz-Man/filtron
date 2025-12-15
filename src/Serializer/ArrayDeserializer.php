<?php

declare( strict_types=1 );

namespace Filtron\Serializer;

use Filtron\Enums\ErrorStrategy;
use Filtron\Exceptions\DeserializationException;
use Filtron\FieldConfig;

/**
 * Configuration-based deserializer that creates associative arrays.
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
 * $user = ArrayDeserializer::deserialize($data, $config);
 * // $user['id'] = 123
 * // $user['name'] = 'John'
 * ```
 */
final class ArrayDeserializer extends DeserializerData {

    /**
     * Deserialize array data to associative array using programmatic configuration.
     *
     * @param array<string, mixed>       $data         Source data
     * @param array<string, FieldConfig> $fieldConfigs Field configuration map
     *
     * @throws DeserializationException
     */
    public static function deserialize( array $data, array $fieldConfigs ): array {
        $array = [];

        foreach ( $fieldConfigs as $propertyName => $fieldConfig ) {

            try {
                $value = self::extractValue( data: $data, fieldConfig: $fieldConfig );

                // Set value in associative array
                $array[$fieldConfig->name] = $value;
            } catch ( DeserializationException $e ) {
                $onError = $fieldConfig->errorStrategy ?? ErrorStrategy::UseDefault;

                // Handle based on error strategy
                if ( ErrorStrategy::Throw === $onError ) {
                    throw $e;
                }

                // Skip - don't set key in array
                if ( ErrorStrategy::Skip === $onError ) {
                    continue;
                }

                // UseDefault - already handled in extractValue
            }
        }

        return $array;
    }
}