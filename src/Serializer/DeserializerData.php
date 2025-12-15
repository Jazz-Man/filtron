<?php

namespace Filtron\Serializer;

use Filtron\Exceptions\DeserializationException;
use Filtron\FieldConfig;
use Filtron\Support\ValueExtractor;

abstract class DeserializerData {
    /**
     * Extract and validate value from data array.
     *
     * @param FieldConfig $fieldConfig Field configuration
     *
     * @throws DeserializationException
     */
    protected static function extractValue( array $data, FieldConfig $fieldConfig ): mixed {
        $value = ValueExtractor::get(
            item: $data,
            path: $fieldConfig->field,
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
