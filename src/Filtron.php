<?php

declare( strict_types=1 );

namespace Filtron;

use ArrayIterator;
use CallbackFilterIterator;
use Closure;
use Countable;
use Exception;
use Filtron\Enums\Operator;
use Filtron\Exceptions\InvalidJsonException;
use Filtron\Exceptions\InvalidOperatorException;
use Filtron\Support\ValueExtractor;
use Generator;
use Iterator;
use IteratorAggregate;
use IteratorIterator;
use JsonException;
use LimitIterator;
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
final class Filtron implements Countable, IteratorAggregate {

    /** @var Closure|iterable<mixed> Data source - Closure for rewindable generators, or iterable */
    private Closure|iterable $source;

    /**
     * @var array{field: string, direction: string}|null
     */
    private ?array $sortConfig = null;

    /**
     * Private constructor - use static factory methods.
     *
     * @param Closure|iterable<mixed> $source
     */
    private function __construct( Closure|iterable $source, ?array $sortConfig = null ) {
        $this->source = $source;
        $this->sortConfig = $sortConfig;
    }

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

    // ============================================================================
    // FILTERING METHODS (using CallbackFilterIterator)
    // ============================================================================

    /**
     * Filter items using field, operator, and value
     * Uses CallbackFilterIterator for SPL-based filtering.
     *
     * @param string $field Field name (supports dot notation)
     *
     * @throws InvalidOperatorException
     */
    public function where( string $field, Operator|string $operator, mixed $value = null ): self {
        if ( \is_string( $operator ) ) {
            $operator = $this->parseOperator( $operator );
        }

        if ( $operator->requiresValue() && null === $value && Operator::EQUAL !== $operator ) {
            throw new InvalidOperatorException( "Operator {$operator->value} requires a value" );
        }

        if ( $operator->requiresArray() && ! \is_array( $value ) ) {
            throw new InvalidOperatorException( "Operator {$operator->value} requires an array value" );
        }

        // Create new instance with CallbackFilterIterator wrapping current source
        $currentSource = $this->source;
        $newSource = function () use ( $currentSource, $field, $operator, $value ) {
            $iterator = $this->resolveIterator( $currentSource );

            return new CallbackFilterIterator(
                $iterator,
                fn ( $item ) => $this->compare(
                    ValueExtractor::get( $item, $field ),
                    $operator,
                    $value
                )
            );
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
     * @throws InvalidOperatorException
     */
    public function whereNull( string $field ): self {
        return $this->where( $field, Operator::IS_NULL );
    }

    /**
     * Filter where field is not null.
     *
     * @throws InvalidOperatorException
     */
    public function whereNotNull( string $field ): self {
        return $this->where( $field, Operator::IS_NOT_NULL );
    }

    /**
     * Filter where field is in array.
     *
     * @throws InvalidOperatorException
     */
    public function whereIn( string $field, array $values ): self {
        return $this->where( $field, Operator::IN, $values );
    }

    /**
     * Filter where field is not in array.
     *
     * @throws InvalidOperatorException
     */
    public function whereNotIn( string $field, array $values ): self {
        return $this->where( $field, Operator::NOT_IN, $values );
    }

    /**
     * Filter where field is between min and max.
     *
     * @throws InvalidOperatorException
     */
    public function whereBetween( string $field, mixed $min, mixed $max ): self {
        return $this->where( $field, Operator::BETWEEN, [$min, $max] );
    }

    // ============================================================================
    // TRANSFORMATION METHODS (using generators)
    // ============================================================================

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

    // ============================================================================
    // PAGINATION METHODS (using LimitIterator)
    // ============================================================================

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

    // ============================================================================
    // SORTING METHODS
    // ============================================================================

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

    // ============================================================================
    // TERMINAL OPERATIONS
    // ============================================================================

    /**
     * Get first item that matches filters.
     *
     * @return mixed|null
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
     */
    public function toArray(): array {
        return iterator_to_array( $this->getIterator(), false );
    }

    /**
     * Get results as JSON string.
     */
    public function toJson( int $flags = 0 ): string {
        return json_encode( $this->toArray(), $flags );
    }

    /**
     * Count filtered results.
     */
    public function count(): int {
        return iterator_count( $this->getIterator() );
    }

    /**
     * Check if results are empty.
     */
    public function isEmpty(): bool {
        return $this->first() === null;
    }

    /**
     * Check if results are not empty.
     */
    public function isNotEmpty(): bool {
        return ! $this->isEmpty();
    }

    /**
     * Execute callback for each item (side effects).
     */
    public function each( callable $callback ): self {
        foreach ( $this->getIterator() as $key => $value ) {
            $callback( $value, $key );
        }

        return $this;
    }

    // ============================================================================
    // ITERATOR IMPLEMENTATION
    // ============================================================================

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

    // ============================================================================
    // PRIVATE HELPER METHODS
    // ============================================================================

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

    /**
     * Compare values using operator.
     */
    private function compare( mixed $fieldValue, Operator $operator, mixed $compareValue ): bool {
        return match ( $operator ) {
            Operator::EQUAL => $fieldValue === $compareValue,
            Operator::NOT_EQUAL => $fieldValue !== $compareValue,
            Operator::GREATER_THAN => $fieldValue > $compareValue,
            Operator::GREATER_THAN_OR_EQUAL => $fieldValue >= $compareValue,
            Operator::LESS_THAN => $fieldValue < $compareValue,
            Operator::LESS_THAN_OR_EQUAL => $fieldValue <= $compareValue,
            Operator::LIKE => \is_string( $fieldValue ) && str_contains( (string) $fieldValue, (string) $compareValue ),
            Operator::NOT_LIKE => \is_string( $fieldValue ) && ! str_contains( (string) $fieldValue, (string) $compareValue ),
            Operator::IN => \is_array( $compareValue ) && \in_array( $fieldValue, $compareValue, true ),
            Operator::NOT_IN => \is_array( $compareValue ) && ! \in_array( $fieldValue, $compareValue, true ),
            Operator::CONTAINS => \is_string( $fieldValue ) && str_contains( (string) $fieldValue, (string) $compareValue ),
            Operator::STARTS_WITH => \is_string( $fieldValue ) && str_starts_with( (string) $fieldValue, (string) $compareValue ),
            Operator::ENDS_WITH => \is_string( $fieldValue ) && str_ends_with( (string) $fieldValue, (string) $compareValue ),
            Operator::BETWEEN => \is_array( $compareValue )
                                 && \count( $compareValue ) === 2
                                 && $fieldValue >= $compareValue[0]
                                 && $fieldValue <= $compareValue[1],
            Operator::IS_NULL => null === $fieldValue,
            Operator::IS_NOT_NULL => null !== $fieldValue,
        };
    }

    /**
     * Parse string operator to Operator enum.
     *
     * @deprecated
     */
    private function parseOperator( string $operator ): Operator {
        $operator = strtolower( trim( $operator ) );

        return match ( $operator ) {
            '=', '==', '===' => Operator::EQUAL,
            '!=', '!==', '<>' => Operator::NOT_EQUAL,
            '>' => Operator::GREATER_THAN,
            '>=' => Operator::GREATER_THAN_OR_EQUAL,
            '<' => Operator::LESS_THAN,
            '<=' => Operator::LESS_THAN_OR_EQUAL,
            'like' => Operator::LIKE,
            'not_like', 'not like' => Operator::NOT_LIKE,
            'in' => Operator::IN,
            'not_in', 'not in' => Operator::NOT_IN,
            'contains' => Operator::CONTAINS,
            'starts_with', 'starts with' => Operator::STARTS_WITH,
            'ends_with', 'ends with' => Operator::ENDS_WITH,
            'between' => Operator::BETWEEN,
            'is_null', 'is null' => Operator::IS_NULL,
            'is_not_null', 'is not null' => Operator::IS_NOT_NULL,
            default => throw InvalidOperatorException::unsupportedOperator( $operator ),
        };
    }
}
