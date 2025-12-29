<?php

namespace Filtron\Serializer;

use Filtron\Dto\FieldConfigDto;
use Filtron\Exceptions\DeserializationException;
use Filtron\Support\ValueExtractor;
use JetBrains\PhpStorm\Deprecated;

#[Deprecated( 'Not sure whether to use it' )]
abstract class DeserializerData {

    /**
         * Extract and validate value from data array.
         *
         * @param FieldConfigDto $fieldConfig Field configuration
         *
         * @throws DeserializationException
         */
    protected static function extractValue( array $data, FieldConfigDto $fieldConfig ): mixed {
        $value = ValueExtractor::get(
            item: $data,
            path: $fieldConfig->field
        );

        if ( $fieldConfig->required && null === $value ) {
            throw DeserializationException::requiredFieldMissing( 'stdClass', $fieldConfig->name );
        }

        // Cast to type if value is not null and type is specified
        if ( null !== $value && null !== $fieldConfig->type ) {
            return $fieldConfig->type->cast( $value );
        }

        return $value;
    }
}
