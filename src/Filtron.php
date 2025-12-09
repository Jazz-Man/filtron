<?php

declare( strict_types=1 );

namespace Filtron;

use ArrayIterator;
use CallbackFilterIterator;
use Closure;
use Countable;
use Exception;
use Filtron\Enums\Comparison;
use Filtron\Enums\GroupRelation;
use Filtron\Exceptions\DeserializationException;
use Filtron\Exceptions\InvalidJsonException;
use Filtron\Exceptions\QueryException;
use Filtron\Serializer\JsonDeserializer;
use Filtron\Serializer\DynamicDeserializer;
use Filtron\Support\FilterGroupBuilder;
use Filtron\Support\ValueExtractor;
use Generator;
use Iterator;
use IteratorAggregate;
use IteratorIterator;
use JetBrains\PhpStorm\Language;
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
final readonly class Filtron implements Countable, IteratorAggregate {

    /**
         * Private constructor - use static factory methods.
         *
         * @param Closure|iterable<mixed>                      $source     Data source - Closure for rewindable generators, or iterable
         * @param array{field: string, direction: string}|null $sortConfig
         */
    private function __construct(
        private Closure|iterable $source,
        private ?array $sortConfig = null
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
            $decoded = json_decode( $json, true, 512, JSON_THROW_ON_ERROR );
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
     * Uses CallbackFilterIterator for SPL-based filtering.
     *
     * @param string $field Field name (supports dot notation)
     *
     * @throws QueryException
     */
    public function where( string $field, Comparison $operator, mixed $value = null ): self {
        // Create new instance with CallbackFilterIterator wrapping current source
        $currentSource = $this->source;
        $newSource = function () use ( $currentSource, $field, $operator, $value ) {
            $iterator = $this->resolveIterator( $currentSource );

            return new CallbackFilterIterator(
                $iterator,
                static fn ( $item ) => $operator->compare(
                    ValueExtractor::get( $item, $field ),
                    $value
                )
            );
        };

        return new self( $newSource, $this->sortConfig );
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
     * $config = [
     *     'id' => [
     *         'field' => 'user_id',
     *         'type' => 'int',
     *         'required' => true,
     *         'strict' => true,
     *     ],
     *     'name' => [
     *         'field' => 'user.profile.name',
     *         'type' => 'string',
     *         'trim' => true,
     *         'default' => 'Unknown',
     *     ],
     * ];
     *
     * $users = Filtron::make($data)->mapToDynamic($config)->toArray();
     * // Each item is stdClass with $user->id and $user->name
     * ```
     *
     * @param array<string, array{
     *     field: string,
     *     type?: string,
     *     required?: bool,
     *     strict?: bool,
     *     trim?: bool,
     *     convertEmptyToNull?: bool,
     *     default?: mixed,
     *     onError?: ErrorStrategy
     * }> $config Field configuration map where keys are property names
     *
     * @return self A new Filtron instance with stdClass objects
     *
     * @throws DeserializationException If validation fails
     */
    public function mapToDynamic( array $config ): self {
        $currentSource = $this->source;
        $newSource = function () use ( $currentSource, $config ): Generator {
            foreach ( $this->resolveIterator( $currentSource ) as $key => $value ) {
                // Ensure value is array
                if ( ! \is_array( $value ) ) {
                    throw new DeserializationException(
                        \sprintf(
                            'Cannot deserialize non-array value to stdClass. Got: %s',
                            get_debug_type( $value )
                        )
                    );
                }

                yield $key => DynamicDeserializer::deserialize( $value, $config );
            }
        };

        return new self( $newSource, $this->sortConfig );
    }

    /**
     * Filter using custom callback.
     */
    public function whereCallback( callable $callback ): self {
        $currentSource = $this->source;
        $newSource = fn () => new CallbackFilterIterator(
            $this->resolveIterator( $currentSource ),
            $callback
        );

        return new self( $newSource, $this->sortConfig );
    }

    /**
     * Filter where field is null.
     *
     * @throws QueryException
     */
    public function whereNull( string $field ): self {
        return $this->where( $field, Comparison::IsNull );
    }

    /**
     * Filter where field is not null.
     *
     * @throws QueryException
     */
    public function whereNotNull( string $field ): self {
        return $this->where( $field, Comparison::IsNotNull );
    }

    /**
     * Filter where field is in array.
     *
     * @throws QueryException
     */
    public function whereIn( string $field, array $values ): self {
        return $this->where( $field, Comparison::In, $values );
    }

    /**
     * Filter where field is not in array.
     *
     * @throws QueryException
     */
    public function whereNotIn( string $field, array $values ): self {
        return $this->where( $field, Comparison::NotIn, $values );
    }

    /**
     * Filter where field is between min and max.
     *
     * @throws QueryException
     */
    public function whereBetween( string $field, mixed $min, mixed $max ): self {
        return $this->where( $field, Comparison::Between, [$min, $max] );
    }

    /**
     * Filter where field is not between min and max.
     *
     * @throws QueryException
     */
    public function whereNotBetween( string $field, mixed $min, mixed $max ): self {
        return $this->where( $field, Comparison::NotBetween, [$min, $max] );
    }

    /**
     * Filter where field matches regular expression.
     *
     * @throws QueryException
     */
    public function whereRegexp( string $field, #[Language( 'regex' )] string $pattern ): self {
        return $this->where( $field, Comparison::Regexp, $pattern );
    }

    /**
     * Filter where field does not match regular expression.
     *
     * @throws QueryException
     */
    public function whereNotRegexp( string $field, #[Language( 'regex' )] string $pattern ): self {
        return $this->where( $field, Comparison::NotRegexp, $pattern );
    }

    /**
     * Filter where field contains substring.
     *
     * @throws QueryException
     */
    public function whereContains( string $field, string $substring ): self {
        return $this->where( $field, Comparison::Contains, $substring );
    }

    /**
     * Filter where field does not contain substring.
     *
     * @throws QueryException
     */
    public function whereNotContains( string $field, string $substring ): self {
        return $this->where( $field, Comparison::NotContain, $substring );
    }

    /**
     * Filter where field starts with substring.
     *
     * @throws QueryException
     */
    public function whereStartsWith( string $field, string $substring ): self {
        return $this->where( $field, Comparison::StartsWith, $substring );
    }

    /**
     * Filter where field ends with substring.
     *
     * @throws QueryException
     */
    public function whereEndsWith( string $field, string $substring ): self {
        return $this->where( $field, Comparison::EndsWith, $substring );
    }

    /**
     * Filter where field is integer.
     *
     * @throws QueryException
     */
    public function whereIsInt( string $field ): self {
        return $this->where( $field, Comparison::IsInt );
    }

    /**
     * Filter where field is float.
     *
     * @throws QueryException
     */
    public function whereIsFloat( string $field ): self {
        return $this->where( $field, Comparison::IsFloat );
    }

    /**
     * Filter where field is numeric.
     *
     * @throws QueryException
     */
    public function whereIsNumeric( string $field ): self {
        return $this->where( $field, Comparison::IsNumeric );
    }

    /**
     * Filter where field is not integer.
     *
     * @throws QueryException
     */
    public function whereIsNotInt( string $field ): self {
        return $this->where( $field, Comparison::IsNotInt );
    }

    /**
     * Filter where field is not float.
     *
     * @throws QueryException
     */
    public function whereIsNotFloat( string $field ): self {
        return $this->where( $field, Comparison::IsNotFloat );
    }

    /**
     * Filter where field is not numeric.
     *
     * @throws QueryException
     */
    public function whereIsNotNumeric( string $field ): self {
        return $this->where( $field, Comparison::IsNotNumeric );
    }

    /**
     * Filter where field is greater than value.
     *
     * @throws QueryException
     */
    public function whereGreaterThan( string $field, mixed $value ): self {
        return $this->where( $field, Comparison::GreaterThan, $value );
    }

    /**
     * Filter where field is greater than or equal to value.
     *
     * @throws QueryException
     */
    public function whereGreaterThanOrEqual( string $field, mixed $value ): self {
        return $this->where( $field, Comparison::GreaterThanOrEqual, $value );
    }

    /**
     * Filter where field is lesser than value.
     *
     * @throws QueryException
     */
    public function whereLesserThan( string $field, mixed $value ): self {
        return $this->where( $field, Comparison::LesserThan, $value );
    }

    /**
     * Filter where field is lesser than or equal to value.
     *
     * @throws QueryException
     */
    public function whereLesserThanOrEqual( string $field, mixed $value ): self {
        return $this->where( $field, Comparison::LesserThanOrEqual, $value );
    }

    /**
     * Filter where field is not equal to value.
     *
     * @throws QueryException
     */
    public function whereNotEquals( string $field, mixed $value ): self {
        return $this->where( $field, Comparison::NotEquals, $value );
    }

    /**
     * Transform each item using callback.
     *
     * Example: ->map(fn($item) => ['id' => $item['id'], 'name' => $item['name']])
     */
    public function map( callable $callback ): self {
        $currentSource = $this->source;
        $newSource = function () use ( $currentSource, $callback ): Generator {
            foreach ( $this->resolveIterator( $currentSource ) as $key => $value ) {
                yield $key => $callback( $value, $key );
            }
        };

        return new self( $newSource, $this->sortConfig );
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
     * @throws ReflectionException      If the class cannot be reflected
     */
    public function mapToClass( string $className ): self {
        $currentSource = $this->source;

        $newSource = function () use ( $currentSource, $className ): Generator {
            foreach ( $this->resolveIterator( $currentSource ) as $key => $value ) {
                // Ensure value is array
                if ( ! \is_array( $value ) ) {
                    throw new DeserializationException( \sprintf( 'Cannot deserialize non-array value to class "%s". Got: %s', $className, get_debug_type( $value ) ) );
                }

                yield $key => JsonDeserializer::deserialize( $className, $value );
            }
        };

        return new self( $newSource, $this->sortConfig );
    }

    /**
     * Map and flatten nested arrays/iterables.
     *
     * Example: Extract all 'stories' from nested structure
     * ->flatMap(fn($item) => $item['stories'] ?? [])
     */
    public function flatMap( callable $callback ): self {
        $currentSource = $this->source;
        $newSource = function () use ( $currentSource, $callback ): Generator {
            foreach ( $this->resolveIterator( $currentSource ) as $key => $value ) {
                $result = $callback( $value, $key );

                if ( is_iterable( $result ) ) {
                    yield from $result;
                } else {
                    yield $result;
                }
            }
        };

        return new self( $newSource, $this->sortConfig );
    }

    /**
     * Extract a single field from each item (using dot notation).
     *
     * Example: Extract all image URLs
     * ->pluck('content.image.filename')
     */
    public function pluck( string $field ): self {
        return $this->map( static fn ( $item ) => ValueExtractor::get( $item, $field ) );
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
            $iterator = $this->resolveIterator( $currentSource );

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

        return new self( $newSource, $this->sortConfig );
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
                $this->resolveIterator( $currentSource ),
                $depth
            );
        };

        return new self( $newSource, $this->sortConfig );
    }

    /**
     * Select specific fields from each item (like SQL SELECT).
     *
     * Example: ->select('id', 'name', 'content.image.filename')
     */
    public function select( string ...$fields ): self {
        return $this->map( static function ( $item ) use ( $fields ) {
            $result = [];

            foreach ( $fields as $field ) {
                $result[$field] = ValueExtractor::get( $item, $field );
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
            $this->resolveIterator( $currentSource ),
            max( 0, $count )
        );

        return new self( $newSource, $this->sortConfig );
    }

    /**
     * Take only N items
     * Uses LimitIterator.
     */
    public function take( int $count ): self {
        $currentSource = $this->source;
        $newSource = fn () => new LimitIterator(
            $this->resolveIterator( $currentSource ),
            0,
            max( 0, $count )
        );

        return new self( $newSource, $this->sortConfig );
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
    public function orderBy( string $field, string $direction = 'asc' ): self {
        return new self( $this->source, [
            'field' => $field,
            'direction' => strtolower( $direction ) === 'desc' ? 'desc' : 'asc',
        ] );
    }

    /**
     * Sort results descending.
     */
    public function orderByDesc( string $field ): self {
        return $this->orderBy( $field, 'desc' );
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
        return iterator_to_array( $this->getIterator(), false );
    }

    /**
     * Get results as JSON string.
     *
     * @throws Exception
     */
    public function toJson( int $flags = 0 ): string {
        return json_encode( $this->toArray(), $flags );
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
     *
     * @return Traversable<int, mixed>
     *
     * @throws Exception
     */
    public function getIterator(): Traversable {
        $iterator = $this->resolveIterator( $this->source );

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
        return $this->filterGroup( GroupRelation::OR, $callback );
    }

    /**
     * Create an XOR group - exactly one filter must match.
     *
     * @param Closure(FilterGroupBuilder): void $callback
     */
    public function xorGroup( Closure $callback ): self {
        return $this->filterGroup( GroupRelation::XOR, $callback );
    }

    /**
     * Create an AND group - all filters must match.
     *
     * @param Closure(FilterGroupBuilder): void $callback
     */
    public function andGroup( Closure $callback ): self {
        return $this->filterGroup( GroupRelation::AND, $callback );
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
        $newSource = fn () => new CallbackFilterIterator(
            $this->resolveIterator( $currentSource ),
            static fn ( $item ) => $builder->matches( $item )
        );

        return new self( $newSource, $this->sortConfig );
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
     * Apply sorting (requires materialization).
     */
    private function applySorting( Iterator $iterator ): Generator {
        $items = iterator_to_array( $iterator, true );

        $field = $this->sortConfig['field'];
        $direction = $this->sortConfig['direction'];
        $multiplier = 'asc' === $direction ? 1 : -1;

        uasort( $items, static function ( $a, $b ) use ( $field, $multiplier ) {
            $valueA = ValueExtractor::get( $a, $field );
            $valueB = ValueExtractor::get( $b, $field );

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
                yield from $this->flattenGenerator( $item, $depth - 1 );
            } else {
                yield $item;
            }
        }
    }
}
