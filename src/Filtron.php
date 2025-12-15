<?php

declare( strict_types=1 );

namespace Filtron;

use ArrayIterator;
use CallbackFilterIterator;
use Closure;
use Countable;
use Exception;
use Filtron\Constants\WhereInterface;
use Filtron\Enums\Comparison;
use Filtron\Enums\GroupRelation;
use Filtron\Exceptions\DeserializationException;
use Filtron\Exceptions\InvalidArgument;
use Filtron\Exceptions\InvalidJsonException;
use Filtron\Exceptions\QueryException;
use Filtron\Serializer\ArrayDeserializer;
use Filtron\Serializer\ObjectDeserializer;
use Filtron\Serializer\JsonDeserializer;
use Filtron\Support\FilterGroupBuilder;
use Filtron\Support\SortConfig;
use Filtron\Support\ValueExtractor;
use Filtron\Traits\WhereTrait;
use Generator;
use Iterator;
use IteratorAggregate;
use IteratorIterator;
use JetBrains\PhpStorm\Deprecated;
use JetBrains\PhpStorm\ExpectedValues;
use JsonException;
use LimitIterator;
use ReflectionException;
use Traversable;

/**
 * Filtron - Flexible PHP framework for filtering, sorting and exploring entity data collections.
 *
 * Refactored to use SPL iterators (CallbackFilterIterator, LimitIterator) combined with
 * generators for optimal memory efficiency and maintainability.
 *
 * Architecture:
 * - Immutable: each method returns new instance
 * - Lazy: operations execute only during iteration
 * - Composable: SPL iterators chain naturally
 */
final readonly class Filtron implements Countable, IteratorAggregate, WhereInterface {

    use WhereTrait;

    /**
     * Private constructor - use static factory methods.
     *
     * @param Closure|iterable                                                     $source        Data source - Closure for rewindable generators, or iterable
     * @param array<string, FieldConfig>                                           $fieldConfigs  Field configurations indexed by name
     * @param array<int, array{field: string, operator: Comparison, value: mixed}> $queuedFilters
     */
    private function __construct(
        private Closure|iterable $source,
        private ?SortConfig $sortConfig = null,
        #[Deprecated] private ?array $fieldConfigs = null,
        private array $queuedFilters = []
    ) {}

    /**
     * Create Filtron from array or iterable.
     *
     * @param iterable<mixed> $data
     */
    public static function make( iterable $data ): self {
        return new self( $data );
    }

    /**
     * Configure field mappings with FieldConfig instances.
     *
     * @param array<string, FieldConfig> $configs Field configurations indexed by name
     *
     * @return self New Filtron instance with configs
     *
     * @throws QueryException If any config value is not FieldConfig instance
     */
    public function withFieldConfigs( array $configs ): self {
        // Validate all values are FieldConfig instances
        foreach ( $configs as $key => $config ) {
            if ( ! $config instanceof FieldConfig ) {
                throw new QueryException( \sprintf( 'All config values must be FieldConfig instances. Invalid config at key "%s"', $key ) );
            }
        }

        return new self(
            source: $this->source,
            sortConfig: $this->sortConfig,
            fieldConfigs: $configs,
            queuedFilters: $this->queuedFilters
        );
    }
    
    /**
     * Configure field mappings with FieldConfig instances.
     *
     * @param array<string, FieldConfig> $configs Field configurations indexed by name
     *
     * @return self New Filtron instance with configs
     *
     * @throws QueryException If any config value is not FieldConfig instance
     */
    
    public function withFieldConfigsNew(array $configs)
    {
        return $this->map(function ($value) use ($configs) {
            return ArrayDeserializer::deserialize($value, $configs);
        });
    }

    /**
     * Create Filtron from a generator factory (Closure)
     * This enables rewindable generators.
     *
     * @param Closure $factory Closure that returns Generator|iterable
     */
    public static function lazy( Closure $factory ): self {
        return new self( $factory );
    }

    /**
     * Create Filtron from JSON string.
     *
     * @throws InvalidJsonException
     */
    public static function fromJson( string $json ): self {
        try {
            $decoded = json_decode( json: $json, associative: true, flags: JSON_THROW_ON_ERROR );
        } catch ( JsonException $e ) {
            throw InvalidJsonException::fromError( $e->getMessage() );
        }

        if ( ! \is_array( $decoded ) ) {
            throw InvalidJsonException::fromError( 'JSON must decode to an array or object' );
        }

        return new self( $decoded );
    }

    /**
     * Filter items using field, operator, and value
     * Queues filters for optimized application during iteration.
     *
     * @param string $field Field name (supports dot notation)
     *
     * @throws QueryException
     */
    public function where( string $field, Comparison $operator, mixed $value = null ): self {
        // Queue the filter instead of immediately applying it
        $queuedFilters = $this->queuedFilters;
        $queuedFilters[] = [
            'field' => $field,
            'operator' => $operator,
            'value' => $value,
        ];

        return new self(
            source: $this->source,
            sortConfig: $this->sortConfig,
            fieldConfigs: $this->fieldConfigs,
            queuedFilters: $queuedFilters
        );
    }

    /**
     * Map each array item to a dynamic stdClass object using programmatic configuration.
     *
     * This method provides an alternative to mapToClass() that doesn't require PHP classes
     * with attributes. Instead, field mapping and validation is configured programmatically
     * through an array. Perfect for dynamic scenarios where field selection is determined
     * at runtime (e.g., by editors through UI).
     *
     * Example:
     * ```php
     * $arrayConfig = [
     *     'id' => new FieldConfig(
     *         name: 'id',
     *         field: 'user_id.name',
     *         type: Type::Int,
     *     ),
     *     'name' => new FieldConfig(
     *         name: 'name',
     *         field: 'profile.name',
     *         type: Type::String,
     *     ),
     * ];
     *
     * $users = Filtron::make($data)->mapToDynamic($arrayConfig)->toArray();
     * // Each item is stdClass with $user->id and $user->name
     * ```
     *
     * @param array<string, FieldConfig> $fieldConfigs Field configuration map where keys are property names
     *
     * @return self A new Filtron instance with stdClass objects
     *
     * @throws DeserializationException If validation fails
     */
    public function mapToDynamic( array $fieldConfigs ): self {

        $newSource = function () use ( $fieldConfigs ): Generator {
            foreach ( $this->resolveIterator( source: $this->source ) as $key => $value ) {
                // Ensure value is array
                if ( ! \is_array( $value ) ) {
                    throw new DeserializationException( \sprintf( 'Cannot deserialize non-array value to stdClass. Got: %s', get_debug_type( $value ) ) );
                }

                yield $key => ObjectDeserializer::deserialize( data: $value, fieldConfigs: $fieldConfigs );
            }
        };

        // Create a new Filtron instance with the field configs for consistent internal processing
        return new self(
            source: $newSource,
            sortConfig: $this->sortConfig,
            fieldConfigs: $fieldConfigs,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Filter using custom callback.
     */
    public function whereCallback( callable $callback ): self {
        $currentSource = $this->source;
        $newSource = fn () => new CallbackFilterIterator(
            iterator: $this->resolveIterator( source: $currentSource ),
            callback: $callback
        );

        return new self(
            source: $newSource,
            sortConfig: $this->sortConfig,
            fieldConfigs: $this->fieldConfigs,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Transform each item using callback.
     *
     * Example: ->map(fn($item) => ['id' => $item['id'], 'name' => $item['name']])
     */
    public function map( callable $callback ): self {
        $newSource = function () use ($callback ): Generator {
            foreach ( $this->resolveIterator( source: $this->source ) as $key => $value ) {
                yield $key => $callback( $value, $key );
            }
        };

        return new self(
            source: $newSource,
            sortConfig: $this->sortConfig,
            fieldConfigs: $this->fieldConfigs,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Map each array item to a strongly-typed object using MapField attributes.
     *
     * This method deserializes array data into objects of the specified class,
     * using the MapField attribute to control field mapping, validation, and error handling.
     *
     * Example:
     * ```php
     * class User {
     *     #[MapField('user_id', required: true)]
     *     public int $id;
     *
     *     #[MapField('user.name', trim: true)]
     *     public string $name;
     * }
     *
     * $users = Filtron::make($data)->mapToClass(User::class)->toArray();
     * ```
     *
     * @template T of object
     *
     * @param class-string<T> $className The fully qualified class name to deserialize to
     *
     * @return self A new Filtron instance with mapped objects
     *
     * @throws DeserializationException If strict validation fails and onError is set to Throw
     * @throws InvalidArgument          If the class cannot be reflected
     * @throws ReflectionException      If the class cannot be reflected
     */
    public function mapToClass( string $className ): self {

        if ( ! class_exists( $className ) ) {
            throw new InvalidArgument( \sprintf( 'Class "%s" does not exist', $className ) );
        }

        $newSource = function () use ( $className ): Generator {
            foreach ( $this->resolveIterator( source: $this->source ) as $key => $value ) {
                // Ensure value is array
                if ( ! \is_array( $value ) ) {
                    throw new DeserializationException( \sprintf( 'Cannot deserialize non-array value to class "%s". Got: %s', $className, get_debug_type( $value ) ) );
                }
                
                yield $key => JsonDeserializer::deserialize( className: $className, data: $value );
            }
        };

        return new self(
            source: $newSource,
            sortConfig: $this->sortConfig,
            fieldConfigs: $this->fieldConfigs,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Map and flatten nested arrays/iterables.
     *
     * Example: Extract all 'stories' from nested structure
     * ->flatMap(fn($item) => $item['stories'] ?? [])
     *
     * @param callable(mixed $value, mixed $key): iterable|mixed $callback callback function that transforms each element
     */
    public function flatMap( callable $callback ): self {
        $currentSource = $this->source;
        $newSource = function () use ( $currentSource, $callback ): Generator {
            foreach ( $this->resolveIterator( source: $currentSource ) as $key => $value ) {
                $result = $callback( $value, $key );

                if ( is_iterable( $result ) ) {
                    yield from $result;
                } else {
                    yield $result;
                }
            }
        };

        return new self(
            source: $newSource,
            sortConfig: $this->sortConfig,
            fieldConfigs: $this->fieldConfigs,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Extract a single field from each item (using dot notation).
     *
     * Example: Extract all image URLs
     * ->pluck('content.image.filename')
     */
    public function pluck( string $field ): self {
        return $this->map( callback: function ( $item ) use ( $field ) {
            // Look up FieldConfig if field configs are available
            $fieldConfig = $this->fieldConfigs[$field] ?? null;

            return ValueExtractor::get(
                item: $item,
                path: $field,
                fieldConfig: $fieldConfig
            );
        } );
    }

    /**
     * Extract the value for a specific key from the collection.
     *
     * This is useful when the collection contains key-value pairs and you want
     * to extract the value associated with a specific key (e.g., 'stories').
     * If the key exists, returns a new collection with the value.
     * If the key doesn't exist, returns an empty collection.
     *
     * @param string $key The key to extract from the collection
     *
     * @return self A new collection containing the value for the specified key, or empty if key not found
     */
    public function extractKey( string $key ): self {
        $currentSource = $this->source;
        $newSource = function () use ( $currentSource, $key ) {
            $iterator = $this->resolveIterator( source: $currentSource );

            // Check if the key exists in the collection
            foreach ( $iterator as $k => $value ) {
                if ( $k === $key ) {

                    if ( is_iterable( $value ) ) {
                        yield from $value;
                    } else {
                        yield $k => $value;
                    }

                    return; // Stop after finding the first match
                }
            }
            // If key not found, we don't yield anything, creating an empty collection
        };

        return new self(
            source: $newSource,
            sortConfig: $this->sortConfig,
            fieldConfigs: $this->fieldConfigs,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Flatten nested arrays to specified depth.
     */
    public function flatten( int $depth = 1 ): self {
        if ( 1 > $depth ) {
            return $this;
        }

        $currentSource = $this->source;
        $newSource = function () use ( $currentSource, $depth ): Generator {
            yield from $this->flattenGenerator(
                items: $this->resolveIterator( source: $currentSource ),
                depth: $depth
            );
        };

        return new self(
            source: $newSource,
            sortConfig: $this->sortConfig,
            fieldConfigs: $this->fieldConfigs,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Select specific fields from each item (like SQL SELECT).
     *
     * Example: ->select('id', 'name', 'content.image.filename')
     */
    public function select( string ...$fields ): self {
        return $this->map( function ( $item ) use ( $fields ) {
            $result = [];

            foreach ( $fields as $field ) {
                // Look up FieldConfig if field configs are available
                $fieldConfig = $this->fieldConfigs[$field] ?? null;

                $result[$field] = ValueExtractor::get(
                    item: $item,
                    path: $field,
                    fieldConfig: $fieldConfig
                );
            }

            return $result;
        } );
    }

    /**
     * Skip N items from the beginning
     * Uses LimitIterator for efficient SPL-based pagination.
     */
    public function skip( int $count ): self {
        $currentSource = $this->source;
        $newSource = fn () => new LimitIterator(
            iterator: $this->resolveIterator( source: $currentSource ),
            offset: max( 0, $count )
        );

        return new self(
            source: $newSource,
            sortConfig: $this->sortConfig,
            fieldConfigs: $this->fieldConfigs,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Take only N items
     * Uses LimitIterator.
     */
    public function take( int $count ): self {
        $currentSource = $this->source;
        $newSource = fn () => new LimitIterator(
            iterator: $this->resolveIterator( $currentSource ),
            offset: 0,
            limit: max( 0, $count )
        );

        return new self(
            source: $newSource,
            sortConfig: $this->sortConfig,
            fieldConfigs: $this->fieldConfigs,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Alias for skip() - Laravel-like.
     */
    public function offset( int $count ): self {
        return $this->skip( $count );
    }

    /**
     * Alias for take() - Laravel-like.
     */
    public function limit( int $count ): self {
        return $this->take( $count );
    }

    /**
     * Sort results by field
     * NOTE: Sorting requires materialization.
     */
    public function orderBy(
        string $field,
        #[ExpectedValues( valuesFromClass: SortConfig::class )]
        string $direction = SortConfig::SORT_ASC
    ): self {

        return new self(
            source: $this->source,
            sortConfig: new SortConfig(
                field: $field,
                direction: $direction
            ),
            fieldConfigs: $this->fieldConfigs,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Get first item that matches filters.
     *
     * @return mixed|null
     *
     * @throws Exception
     */
    public function first(): mixed {
        foreach ( $this->getIterator() as $item ) {
            return $item;
        }

        return null;
    }

    /**
     * Get all items as array (materializes the iterator chain).
     *
     * @return array<int, mixed>
     *
     * @throws Exception
     */
    public function toArray(): array {
        return iterator_to_array( iterator: $this->getIterator(), preserve_keys: false );
    }

    /**
     * Get results as JSON string.
     *
     * @throws Exception
     */
    public function toJson( int $flags = 0 ): string {
        return json_encode( value: $this->toArray(), flags: $flags );
    }

    /**
     * Count filtered results.
     *
     * @throws Exception
     */
    public function count(): int {
        return iterator_count( $this->getIterator() );
    }

    /**
     * Check if results are empty.
     *
     * @throws Exception
     */
    public function isEmpty(): bool {
        return $this->first() === null;
    }

    /**
     * Check if results are not empty.
     *
     * @throws Exception
     */
    public function isNotEmpty(): bool {
        return ! $this->isEmpty();
    }

    /**
     * Execute callback for each item (side effects).
     *
     * @throws Exception
     */
    public function each( callable $callback ): self {
        foreach ( $this->getIterator() as $key => $value ) {
            $callback( $value, $key );
        }

        return $this;
    }

    /**
     * Get iterator for foreach support
     * This is where the magic happens - SPL chain + generators execute here.
     * Applies queued filters in optimized order (regular before external) to reduce external loader calls.
     *
     * @return Traversable<int, mixed>
     *
     * @throws Exception
     */
    public function getIterator(): Traversable {
        $iterator = $this->resolveIterator( $this->source );

        // Apply queued filters in optimized order (regular before external)
        if ( ! empty( $this->queuedFilters ) ) {
            $iterator = $this->applyOptimizedFilters( iterator: $iterator, filters: $this->queuedFilters );
        }

        // If sorting required, must materialize
        if ( null !== $this->sortConfig ) {
            yield from $this->applySorting( $iterator );

            return;
        }

        // Otherwise, lazy evaluation through SPL chain
        yield from $iterator;
    }

    /**
     * Create an OR group - at least one filter must match.
     *
     * @param Closure(FilterGroupBuilder): void $callback
     */
    public function orGroup( Closure $callback ): self {
        return $this->filterGroup( relation: GroupRelation::OR, callback: $callback );
    }

    /**
     * Create an XOR group - exactly one filter must match.
     *
     * @param Closure(FilterGroupBuilder): void $callback
     */
    public function xorGroup( Closure $callback ): self {
        return $this->filterGroup( relation: GroupRelation::XOR, callback: $callback );
    }

    /**
     * Create an AND group - all filters must match.
     *
     * @param Closure(FilterGroupBuilder): void $callback
     */
    public function andGroup( Closure $callback ): self {
        return $this->filterGroup( relation: GroupRelation::AND, callback: $callback );
    }

    /**
     * Create a filter group with specified relation.
     *
     * @param Closure(FilterGroupBuilder): void $callback
     */
    private function filterGroup( GroupRelation $relation, Closure $callback ): self {
        // Build the group
        $builder = new FilterGroupBuilder( $relation );
        $callback( $builder );

        // If group is empty, return unchanged
        if ( $builder->isEmpty() ) {
            return $this;
        }

        // Wrap in CallbackFilterIterator
        $currentSource = $this->source;
        $fieldConfigs = $this->fieldConfigs; // Capture fieldConfigs to use in closure
        $newSource = fn () => new CallbackFilterIterator(
            iterator: $this->resolveIterator( $currentSource ),
            callback: static fn ( $item ) => $builder->matches( item: $item, fieldConfigs: $fieldConfigs )
        );

        return new self(
            source: $newSource,
            sortConfig: $this->sortConfig,
            fieldConfigs: $this->fieldConfigs,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Resolve source (Closure or iterable) to Iterator.
     *
     * @throws Exception
     */
    private function resolveIterator( Closure|iterable $source ): Iterator {
        // If Closure, call it to get iterable
        $resolved = $source instanceof Closure ? $source() : $source;

        if ( $resolved instanceof Iterator ) {
            return $resolved;
        }

        if ( $resolved instanceof IteratorAggregate ) {
            return $resolved->getIterator();
        }

        if ( \is_array( $resolved ) ) {
            return new ArrayIterator( $resolved );
        }

        return new IteratorIterator( $resolved );
    }

    /**
     * Apply queued filters in optimized order (regular filters before external filters).
     * This optimization reduces external loader calls by filtering the dataset with
     * regular filters first, so fewer items need to have their external data loaded.
     *
     * @param array<int, array{field: string, operator: Comparison, value: mixed}> $filters
     */
    private function applyOptimizedFilters( Iterator $iterator, array $filters ): Iterator {
        // Separate regular and external filters
        $regularFilters = [];
        $externalFilters = [];

        foreach ( $filters as $filter ) {
            $field = $filter['field'];
            // Check if this field has an external loader configured
            $isExternal = isset( $this->fieldConfigs[$field] )
                          && null !== $this->fieldConfigs[$field]
                          && null !== $this->fieldConfigs[$field]->loader;

            if ( $isExternal ) {
                $externalFilters[] = $filter;
            } else {
                $regularFilters[] = $filter;
            }
        }

        // Apply regular filters first to reduce the dataset
        $filteredIterator = $iterator;

        foreach ( $regularFilters as $filter ) {
            $filteredIterator = new CallbackFilterIterator(
                iterator: $filteredIterator,
                callback: function ( $item ) use ( $filter ) {
                    // Look up FieldConfig if field configs are available
                    $fieldConfig = $this->fieldConfigs[$filter['field']] ?? null;

                    $fieldValue = ValueExtractor::get(
                        item: $item,
                        path: $filter['field'],
                        fieldConfig: $fieldConfig
                    );

                    return $filter['operator']->compare( $fieldValue, $filter['value'] );
                }
            );
        }

        // Then apply external filters to the smaller dataset
        // For now, continue with individual processing, but the architecture allows for future
        // batch loading improvements that maintain lazy evaluation without materializing the full dataset
        foreach ( $externalFilters as $filter ) {
            $field = $filter['field'];
            $fieldConfig = $this->fieldConfigs[$field] ?? null;

            $filteredIterator = new CallbackFilterIterator(
                iterator: $filteredIterator,
                callback: static function ( $item ) use ( $filter, $fieldConfig ) {
                    $fieldValue = ValueExtractor::get(
                        item: $item,
                        path: $filter['field'],
                        fieldConfig: $fieldConfig
                    );

                    return $filter['operator']->compare( $fieldValue, $filter['value'] );
                }
            );
        }

        return $filteredIterator;
    }

    /**
     * Apply sorting (requires materialization).
     */
    private function applySorting( Iterator $iterator ): Generator {
        $items = iterator_to_array( iterator: $iterator );

        $field = $this->sortConfig->field;
        $direction = $this->sortConfig->direction;
        $multiplier = SortConfig::SORT_ASC === $direction ? 1 : -1;

        uasort( array: $items, callback: function ( $a, $b ) use ( $field, $multiplier ) {
            // Look up FieldConfig if field configs are available
            $fieldConfig = $this->fieldConfigs[$field] ?? null;

            $valueA = ValueExtractor::get(
                item: $a,
                path: $field,
                fieldConfig: $fieldConfig
            );
            $valueB = ValueExtractor::get(
                item: $b,
                path: $field,
                fieldConfig: $fieldConfig
            );

            return $multiplier * ( $valueA <=> $valueB );
        } );

        yield from $items;
    }

    /**
     * Recursive flatten helper.
     */
    private function flattenGenerator( iterable $items, int $depth ): Generator {
        foreach ( $items as $item ) {
            if ( is_iterable( $item ) && 0 < $depth ) {
                yield from $this->flattenGenerator( items: $item, depth: $depth - 1 );
            } else {
                yield $item;
            }
        }
    }
}
