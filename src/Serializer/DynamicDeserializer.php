<?php

declare( strict_types=1 );

namespace Filtron\Serializer;

use Exception;
use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\Exceptions\DeserializationException;
use Filtron\Support\LoaderRegistry;
use Filtron\Support\ValueExtractionContext;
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
         * @param array<string, mixed> $data Source data
         * @param array<string, array{
         *     field: string,
         *     type?: string,
         *     required?: bool,
         *     strict?: bool,
         *     trim?: bool,
         *     convertEmptyToNull?: bool,
         *     default?: mixed,
         *     onError?: ErrorStrategy,
         *     external?: bool,
         *     loader?: string|callable,
         *     identifier?: string
         * }> $config Field configuration map
         * @param LoaderRegistry|null $loaderRegistry Optional loader registry for external fields
         *
         * @throws DeserializationException
         */
    public static function deserialize(
        array $data,
        array $config,
        ?LoaderRegistry $loaderRegistry = null
    ): stdClass {
        $object = new stdClass();

        // Create context if we have external fields and a loader registry
        $context = null;

        if ( null !== $loaderRegistry ) {
            $hasExternalFields = false;

            foreach ( $config as $fieldConfig ) {
                if ( true === ( $fieldConfig['external'] ?? false ) ) {
                    $hasExternalFields = true;

                    break;
                }
            }

            if ( $hasExternalFields ) {
                $context = new ValueExtractionContext( $config, $loaderRegistry );
            }
        }

        foreach ( $config as $propertyName => $fieldConfig ) {
            try {
                $value = self::extractValue( $data, $propertyName, $fieldConfig, $context );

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
     * Extract and validate value from data array.
     *
     * @param array<string, mixed>        $fieldConfig
     * @param ValueExtractionContext|null $context     Optional context for external field resolution
     *
     * @throws DeserializationException
     */
    private static function extractValue(
        array $data,
        string $propertyName,
        array $fieldConfig,
        ?ValueExtractionContext $context = null
    ): mixed {
        // Check if it's an external field
        if ( true === ( $fieldConfig['external'] ?? false ) ) {
            // For external fields, we need to use the identifier to get the external data
            $identifierPath = $fieldConfig['identifier'] ?? $fieldConfig['field'] ?? $propertyName;
            $identifier = ValueExtractor::get( $data, $identifierPath );

            // Get the loader
            $loader = $fieldConfig['loader'] ?? null;

            if ( \is_string( $loader ) && null !== $context ) {
                // Get loader from registry by name
                $loaderInstance = $context->loaderRegistry->getLoader( $loader );
            } elseif ( \is_callable( $loader ) ) {
                // Use the loader directly if it's a callable
                $loaderInstance = $loader;
            } else {
                throw new DeserializationException( "Invalid loader configuration for field '{$propertyName}'. Expected string name or callable." );
            }

            // Load the value
            $value = null;
            $loadFailed = false;

            try {
                if ( \is_object( $loaderInstance ) && method_exists( $loaderInstance, 'load' ) ) {
                    $value = $loaderInstance->load( $identifier );
                } else {
                    // If it's a callable, invoke it directly
                    $value = $loaderInstance( $identifier );
                }
            } catch ( Exception $e ) {
                $loadFailed = true;
            }

            // Handle loading failure according to error strategy
            if ( $loadFailed ) {
                $errorStrategy = $fieldConfig['onError'] ?? ErrorStrategy::UseDefault;

                if ( ErrorStrategy::Throw === $errorStrategy ) {
                    throw new DeserializationException( "External loader failed for field '{$propertyName}' with identifier '{$identifier}': ".$e->getMessage(), 0, $e );
                }

                // Use default value or null
                $value = $fieldConfig['default'] ?? null;
            }
        } else {
            // Regular field - extract using dot notation
            $field = $fieldConfig['field'];
            $value = ValueExtractor::get( $data, $field, null, '.', $context );
        }

        // Check if field is required
        $required = $fieldConfig['required'] ?? false;

        if ( $required && null === $value ) {
            $onError = $fieldConfig['onError'] ?? ErrorStrategy::UseDefault;

            if ( ErrorStrategy::UseDefault === $onError && \array_key_exists( 'default', $fieldConfig ) ) {
                return $fieldConfig['default'];
            }

            throw DeserializationException::requiredFieldMissing( 'stdClass', $fieldConfig['field'] ?? $propertyName );
        }

        // If value is null and we have default, use it
        if ( null === $value && \array_key_exists( 'default', $fieldConfig ) ) {
            return $fieldConfig['default'];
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
                $onError = $fieldConfig['onError'] ?? ErrorStrategy::UseDefault;

                // Type validation failed
                if ( ErrorStrategy::UseDefault === $onError && \array_key_exists( 'default', $fieldConfig ) ) {
                    return $fieldConfig['default'];
                }

                throw DeserializationException::invalidType( 'stdClass', $fieldConfig['field'] ?? $propertyName, $typeName, $value );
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
