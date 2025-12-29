<?php

declare( strict_types=1 );

namespace Filtron\Serializer;

use Filtron\Dto\DataObject;
use Filtron\Dto\FieldConfigDto;
use Filtron\Exceptions\DeserializationException;
use JetBrains\PhpStorm\Deprecated;

/**
 * Configuration-based deserializer that creates stdClass objects.
 * Allows programmatic field definition without PHP class attributes.
 *
 * Example:
 * ```php
 * $config = [
 *     'id' => new FieldConfigDto(
 *         name: 'id',
 *         type: TypeEnum::Int,
 *         required: true,
 *     ),
 *     'name' => new FieldConfigDto(
 *         name: 'name',
 *         type: TypeEnum::String,
 *     ),
 * ];
 *
 * $user = ObjectDeserializer::deserialize($data, $config);
 * // $user->id = 123
 * // $user->name = 'John'
 * ```
 */
#[Deprecated( 'Not sure whether to use it' )]
final class ObjectDeserializer extends DeserializerData {

    /**
         * Deserialize array data to stdClass using programmatic configuration.
         *
         * @param array<string, mixed>          $data         Source data
         * @param array<string, FieldConfigDto> $fieldConfigs Field configuration map
         *
         * @throws DeserializationException
         */
    public static function deserialize( array $data, array $fieldConfigs ): DataObject {
        $object = new DataObject( $data );

        foreach ( $fieldConfigs as $propertyName => $fieldConfig ) {

            try {
                $value = self::extractValue( data: $data, fieldConfig: $fieldConfig );

                // Set property on stdClass
                $object->{$fieldConfig->name} = $value;
            } catch ( DeserializationException $e ) {
                // Handle based on field configuration requirements
                if ( $fieldConfig->required && ! $fieldConfig->isNullable ) {
                    throw $e;
                }

                // For optional fields, continue without setting the property
                continue;
            }
        }

        return $object;
    }
}
