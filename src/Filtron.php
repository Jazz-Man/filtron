<?php

declare( strict_types=1 );

namespace Filtron;

use ArrayIterator;
use CallbackFilterIterator;
use Closure;
use Countable;
use Exception;
use Filtron\Collections\FieldConfigCollection;
use Filtron\Constants\WhereInterface;
use Filtron\Dto\FieldConfigDto;
use Filtron\Enums\Comparison;
use Filtron\Enums\GroupRelation;
use Filtron\Exceptions\DeserializationException;
use Filtron\Services\DataValidatorService;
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
     * @param FieldConfigCollection|null                                           $fieldConfigs  Field configurations collection
     * @param array<int, array{field: string, operator: Comparison, value: mixed}> $queuedFilters
     */
    private function __construct(
        private Closure|iterable $source,
        private ?SortConfig $sortConfig = null,
        private ?FieldConfigCollection $fieldConfigs = null,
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
     * Configure field mappings with FieldConfigCollection.
     *
     * @param FieldConfigCollection $fieldConfigs Field configuration collection
     *
     * @return self New Filtron instance with configs
     */
    public function withFieldConfigs( FieldConfigCollection $fieldConfigs ): self {
        return new self(
            source: $this->source,
            sortConfig: $this->sortConfig,
            fieldConfigs: $fieldConfigs,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Add a single field configuration to the existing collection.
     *
     * @param FieldConfigDto $fieldConfig Field configuration to add
     *
     * @return self New Filtron instance with updated configs
     */
    public function addFieldConfig( FieldConfigDto $fieldConfig ): self {
        $fieldConfigs = $this->fieldConfigs ?? new FieldConfigCollection();
        $fieldConfigs->add( $fieldConfig );

        return new self(
            source: $this->source,
            sortConfig: $this->sortConfig,
            fieldConfigs: $fieldConfigs,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Validates a value against a specific field configuration.
     *
     * @param string $fieldName The name of the field to validate against
     * @param mixed  $value     The value to validate
     *
     * @return array<string> List of validation errors
     */
    public function validateField(string $fieldName, mixed $value): array {
        if (null === $this->fieldConfigs) {
            return []; // No field configs provided, so no validation to perform
        }

        $fieldConfig = $this->fieldConfigs->get($fieldName);
        if (null === $fieldConfig) {
            return ["Field '{$fieldName}' is not defined in the field configurations."];
        }

        return $fieldConfig->validate($value);
    }

    /**
     * Validates an entire item (array) against all field configurations.
     *
     * @param array<string, mixed> $item The item to validate
     *
     * @return array<string, array<string>> Associative array of field names to arrays of error messages
     */
    public function validateItem(array $item): array {
        if (null === $this->fieldConfigs) {
            return []; // No field configs provided, so no validation to perform
        }

        $validatorService = new DataValidatorService($this->fieldConfigs);
        return $validatorService->validateItem($item);
    }

    /**
     * Gets the field configuration for a specific field.
     *
     * @param string $fieldName The name of the field to retrieve
     *
     * @return FieldConfigDto|null The field configuration if found, null otherwise
     */
    public function getFieldConfig(string $fieldName): ?FieldConfigDto {
        if (null === $this->fieldConfigs) {
            return null;
        }

        return $this->fieldConfigs->get($fieldName);
    }

    /**
     * Checks if a field configuration exists.
     *
     * @param string $fieldName The name of the field to check
     *
     * @return bool True if the field configuration exists, false otherwise
     */
    public function hasFieldConfig(string $fieldName): bool {
        if (null === $this->fieldConfigs) {
            return false;
        }

        return $this->fieldConfigs->has($fieldName);
    }

    /**
     * Removes a field configuration.
     *
     * @param string $fieldName The name of the field configuration to remove
     *
     * @return self New Filtron instance without the specified field configuration
     */
    public function removeFieldConfig(string $fieldName): self {
        $fieldConfigs = $this->fieldConfigs ?? new FieldConfigCollection();
        $fieldConfigs->remove($fieldName);

        return new self(
            source: $this->source,
            sortConfig: $this->sortConfig,
            fieldConfigs: $fieldConfigs,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Gets all field configurations.
     *
     * @return array<string, FieldConfigDto> Array of field configurations indexed by name
     */
    public function getFieldConfigs(): array {
        if (null === $this->fieldConfigs) {
            return [];
        }

        return $this->fieldConfigs->all();
    }

    /**
     * Clears all field configurations.
     *
     * @return self New Filtron instance without any field configurations
     */
    public function clearFieldConfigs(): self {
        return new self(
            source: $this->source,
            sortConfig: $this->sortConfig,
            fieldConfigs: null,
            queuedFilters: $this->queuedFilters
        );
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
        // Optionally validate that the field exists in field configs if provided
        if (null !== $this->fieldConfigs && !$this->fieldConfigs->has($field)) {
            // We can log or handle unknown fields if needed, but for now just queue the filter
        }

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
     * $fieldConfigs = new FieldConfigCollection([
     *     new FieldConfigDto(
     *         name: 'id',
     *         type: Type::Int,
     *     ),
     *     new FieldConfigDto(
     *         name: 'name',
     *         type: Type::String,
     *     ),
     * ]);
     *
     * $users = Filtron::make($data)->withFieldConfigs($fieldConfigs)->mapToDynamic()->toArray();
     * // Each item is stdClass with $user->id and $user->name
     * ```
     *
     * @return self A new Filtron instance with stdClass objects
     *
     * @throws DeserializationException If validation fails
     */
    public function mapToDynamic(): self {
        $fieldConfigs = $this->fieldConfigs ?? new FieldConfigCollection();

        $newSource = function () use ( $fieldConfigs ): Generator {
            foreach ( $this->resolveIterator( source: $this->source ) as $key => $value ) {
                // Ensure value is array
                if ( ! \is_array( $value ) ) {
                    throw new DeserializationException( \sprintf( 'Cannot deserialize non-array value to stdClass. Got: %s', get_debug_type( $value ) ) );
                }

                yield $key => ObjectDeserializer::deserialize( data: $value, fieldConfigs: $fieldConfigs->all() );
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
            $fieldConfig = $this->fieldConfigs?->get($field);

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
                $fieldConfig = $this->fieldConfigs?->get($field);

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
            callback: static fn ( $item ) => $builder->matches( item: $item, fieldConfigs: $fieldConfigs?->all() )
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
            $fieldConfig = $this->fieldConfigs?->get($field);
            $isExternal = $fieldConfig?->loader !== null;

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
                    $fieldConfig = $this->fieldConfigs?->get($filter['field']);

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
            $fieldConfig = $this->fieldConfigs?->get($field);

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
            $fieldConfig = $this->fieldConfigs?->get($field);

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

            // Handle null values: nulls should always be sorted last regardless of direction
            if (null === $valueA && null === $valueB) {
                // Both are null, maintain relative order
                return 0;
            } elseif (null === $valueA) {
                // Only valueA is null, put it last regardless of sort direction
                return 1; // positive value means $valueA is greater (last)
            } elseif (null === $valueB) {
                // Only valueB is null, put it last regardless of sort direction
                return -1; // negative value means $valueB is greater (last)
            }

            // Both values are non-null, use standard comparison
            return $multiplier * ( $valueA <=> $valueB );
        } );

        yield from $items;
    }

    /**
     * Validates items against field configurations and returns only valid items.
     *
     * @return self New Filtron instance containing only valid items
     */
    public function validateOnly(): self {
        $fieldConfigs = $this->fieldConfigs ?? new FieldConfigCollection();
        $validatorService = new DataValidatorService($fieldConfigs);

        $newSource = function () use ($validatorService): Generator {
            foreach ($this->resolveIterator($this->source) as $key => $item) {
                if (!is_array($item)) {
                    yield $key => $item;
                    continue;
                }

                if ($validatorService->isItemValid($item)) {
                    yield $key => $item;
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
     * Validates items and returns items that have validation errors.
     *
     * @return self New Filtron instance containing only invalid items with their errors
     */
    public function validateInvalid(): self {
        $fieldConfigs = $this->fieldConfigs ?? new FieldConfigCollection();
        $validatorService = new DataValidatorService($fieldConfigs);

        $newSource = function () use ($validatorService): Generator {
            foreach ($this->resolveIterator($this->source) as $key => $item) {
                if (!is_array($item)) {
                    yield $key => $item;
                    continue;
                }

                if (!$validatorService->isItemValid($item)) {
                    $errors = $validatorService->validateItem($item);
                    // Adding the errors to the item for visibility
                    if (is_array($item)) {
                        $itemWithErrors = $item;
                        $itemWithErrors['_validation_errors'] = $errors;
                        yield $key => $itemWithErrors;
                    } else {
                        yield $key => $item;
                    }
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
     * Applies validation to items and adds validation errors to each item under '_validation_errors' key.
     *
     * @return self New Filtron instance with validation errors added to each item
     */
    public function addValidationErrors(): self {
        $fieldConfigs = $this->fieldConfigs ?? new FieldConfigCollection();
        $validatorService = new DataValidatorService($fieldConfigs);

        $newSource = function () use ($validatorService): Generator {
            foreach ($this->resolveIterator($this->source) as $key => $item) {
                if (!is_array($item)) {
                    yield $key => $item;
                    continue;
                }

                $errors = $validatorService->validateItem($item);

                $itemWithErrors = $item;
                $itemWithErrors['_validation_errors'] = $errors;

                yield $key => $itemWithErrors;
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
