<?php

declare( strict_types=1 );

namespace Filtron\Support;

use Exception;
use Filtron\Enums\ErrorStrategy;
use Filtron\Enums\Type;
use Filtron\Exceptions\QueryException;

/**
 * Extract values from arrays and objects using dot notation.
 * Extended to support external data source resolution.
 */
class ValueExtractor {

    /**
         * Get a value from an array, object, or external data source.
         *
         * @param mixed                       $item      The item to extract from
         * @param string                      $path      The path in dot notation
         * @param mixed                       $default   Default value if path not found
         * @param string                      $separator Path separator (default: '.')
         * @param ValueExtractionContext|null $context   Optional context for external field resolution
         *
         * @return mixed The extracted or loaded value
         *
         * @throws QueryException If external loading fails with ErrorStrategy::Throw
         */
    public static function get(
        mixed $item,
        string $path,
        mixed $default = null,
        string $separator = '.',
        ?ValueExtractionContext $context = null
    ): mixed {
        if ( null !== $context && isset( $context->fieldConfigs[$path] ) ) {
            $fieldConfig = $context->fieldConfigs[$path];

            // Check if it's an external field
            if ( true === ( $fieldConfig['external'] ?? false ) ) {
                return self::resolveExternalField( $item, $path, $context );
            }
            // It's a regular field configuration - use the field path from config
            $configPath = $fieldConfig['field'] ?? $path;
            $value = self::extractValueFromItem( $item, $configPath, $default, $separator );

            // Apply type validation and casting if specified
            if ( isset( $fieldConfig['type'] ) ) {
                $value = self::validateAndCastValue( $value, $fieldConfig, $path );
            }

            return $value;

        }

        // Fall back to regular dot notation extraction
        if ( empty( $path ) ) {
            return $item;
        }

        $keys = explode( $separator, $path );
        $value = $item;

        foreach ( $keys as $key ) {
            if ( \is_array( $value ) ) {
                if ( ! \array_key_exists( $key, $value ) ) {
                    return $default;
                }
                $value = $value[$key];
            } elseif ( \is_object( $value ) ) {
                if ( ! property_exists( $value, $key ) && ! isset( $value->{$key} ) ) {
                    return $default;
                }
                $value = $value->{$key};
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Check if a path exists in an item.
     *
     * @param mixed  $item      The item to check
     * @param string $path      The path in dot notation
     * @param string $separator Path separator (default: '.')
     */
    public static function has( mixed $item, string $path, string $separator = '.' ): bool {
        if ( empty( $path ) ) {
            return true;
        }

        $keys = explode( $separator, $path );
        $value = $item;

        foreach ( $keys as $key ) {
            if ( \is_array( $value ) ) {
                if ( ! \array_key_exists( $key, $value ) ) {
                    return false;
                }
                $value = $value[$key];
            } elseif ( \is_object( $value ) ) {
                if ( ! property_exists( $value, $key ) && ! isset( $value->{$key} ) ) {
                    return false;
                }
                $value = $value->{$key};
            } else {
                return false;
            }
        }

        return true;
    }

    /**
     * Get multiple values from an item.
     *
     * @param mixed                           $item      The item to extract from
     * @param array<string|array-key, string> $paths     Array of paths in dot notation
     * @param string                          $separator Path separator (default: '.')
     * @param ValueExtractionContext|null     $context   Optional context for external field resolution
     *
     * @return array<string, mixed>
     */
    public static function getMany(
        mixed $item,
        array $paths,
        string $separator = '.',
        ?ValueExtractionContext $context = null
    ): array {
        $result = [];

        foreach ( $paths as $alias => $path ) {
            $name_alias = \is_int( $alias ) ? $path : $alias;

            $result[$name_alias] = self::get( item: $item, path: $path, separator: $separator, context: $context );
        }

        return $result;
    }

    /**
     * Extract value from item using dot notation.
     *
     * @internal
     */
    private static function extractValueFromItem( mixed $item, string $path, mixed $default, string $separator ): mixed {
        if ( empty( $path ) ) {
            return $item;
        }

        $keys = explode( $separator, $path );
        $value = $item;

        foreach ( $keys as $key ) {
            if ( \is_array( $value ) ) {
                if ( ! \array_key_exists( $key, $value ) ) {
                    return $default;
                }
                $value = $value[$key];
            } elseif ( \is_object( $value ) ) {
                if ( ! property_exists( $value, $key ) && ! isset( $value->{$key} ) ) {
                    return $default;
                }
                $value = $value->{$key};
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Validate and cast value according to field config, with proper error handling.
     *
     * @internal
     */
    private static function validateAndCastValue( mixed $value, array $fieldConfig, string $fieldName ): mixed {
        $type = $fieldConfig['type'] ?? null;

        if ( null === $type ) {
            return $value;
        }

        // Try to get the Type enum from the string
        $typeEnum = Type::tryFromName( $type );

        if ( null === $typeEnum ) {
            $errorStrategy = $fieldConfig['onError'] ?? ErrorStrategy::UseDefault;

            if ( ErrorStrategy::Throw === $errorStrategy ) {
                throw new QueryException( "Invalid type configuration '".$type."' for field '".$fieldName."'" );
            }

            return $fieldConfig['default'] ?? $value;
        }

        // Validate the value against the type
        if ( ! $typeEnum->validate( $value ) ) {
            $errorStrategy = $fieldConfig['onError'] ?? ErrorStrategy::UseDefault;

            if ( ErrorStrategy::Throw === $errorStrategy ) {
                throw new QueryException( "Type validation failed for field '".$fieldName."': value is not of type {$type}" );
            }

            return $fieldConfig['default'] ?? $value;
        }

        // Cast the value to the required type
        return $typeEnum->cast( $value );
    }

    /**
     * Check if path represents an external field in configuration.
     *
     * @internal
     */
    private static function isExternalField( string $path, ?ValueExtractionContext $context ): bool {
        if ( null === $context ) {
            return false;
        }

        return isset( $context->fieldConfigs[$path] )
               && true === ( $context->fieldConfigs[$path]['external'] ?? false );
    }

    /**
     * Resolve external field value by invoking loader.
     *
     * @internal
     *
     * @throws QueryException If loading fails with ErrorStrategy::Throw
     */
    private static function resolveExternalField(
        mixed $item,
        string $path,
        ValueExtractionContext $context
    ): mixed {
        $fieldConfig = $context->fieldConfigs[$path];

        // Extract identifier from the item using the identifier path
        $identifierPath = $fieldConfig['identifier'] ?? $fieldConfig['field'] ?? $path;
        $identifier = self::get( $item, $identifierPath );

        // Get the loader - either by name from registry or directly from config
        $loader = $fieldConfig['loader'] ?? null;

        if ( \is_string( $loader ) ) {
            // Get loader from registry by name
            $loaderInstance = $context->loaderRegistry->getLoader( $loader );
        } elseif ( \is_callable( $loader ) ) {
            // Use the loader directly if it's a callable
            $loaderInstance = $loader;
        } else {
            throw new QueryException( "Invalid loader configuration for field '{$path}'. Expected string name or callable." );
        }

        // Try to load the value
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

        // Apply type validation if specified in config
        if ( isset( $fieldConfig['type'] ) && ! $loadFailed ) {
            $value = self::validateAndCastValue( $value, $fieldConfig, $path );
        }

        // Handle loading failure according to error strategy
        if ( $loadFailed ) {
            $errorStrategy = $fieldConfig['onError'] ?? ErrorStrategy::UseDefault;

            if ( ErrorStrategy::Throw === $errorStrategy ) {
                throw new QueryException( "External loader failed for field '{$path}' with identifier '{$identifier}': ".$e->getMessage(), 0, $e );
            }

            // Use default value or null
            $value = $fieldConfig['default'] ?? null;
        }

        // Check if field is required and value is null
        if ( ( $fieldConfig['required'] ?? false ) && null === $value ) {
            $errorStrategy = $fieldConfig['onError'] ?? ErrorStrategy::Throw;

            if ( ErrorStrategy::Throw === $errorStrategy ) {
                throw new QueryException( "Required external field '{$path}' returned null value" );
            }

            $value = $fieldConfig['default'] ?? null;
        }

        return $value;
    }
}
