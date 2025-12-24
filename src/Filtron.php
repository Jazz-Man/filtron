<?php

declare( strict_types=1 );

namespace Filtron;

use ArrayIterator;
use CallbackFilterIterator;
use Closure;
use Exception;
use Filtron\Collections\FieldConfigCollection;
use Filtron\Constants\WhereInterface;
use Filtron\Enums\ComparisonEnum;
use Filtron\Exceptions\QueryException;
use Filtron\Support\DataLoader;
use Filtron\Support\ResolveIterator;
use Filtron\Support\SortConfig;
use Filtron\Support\ValueExtractor;
use Filtron\Traits\WhereGroupTrait;
use Filtron\Traits\WhereTrait;
use Generator;
use Iterator;
use IteratorAggregate;
use JetBrains\PhpStorm\Deprecated;
use JetBrains\PhpStorm\ExpectedValues;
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
 *
 * @TODO
 * - add pagination
 * - and items count
 */
final readonly class Filtron implements IteratorAggregate, WhereInterface {

    use WhereGroupTrait;
    use WhereTrait;

    #[Deprecated]
    private Closure|iterable $source;

    /**
     * Private constructor - use static factory methods.
     *
     * @param Closure|iterable                                                         $source        Data source - Closure for rewindable generators, or iterable
     * @param array<int, array{field: string, operator: ComparisonEnum, value: mixed}> $queuedFilters
     */
    private function __construct(
        Closure|iterable $source,
        private ArrayIterator $originalData,
        private ArrayIterator $filteredData,
        private DataLoader $dataLoader,
        private FieldConfigCollection $fieldCollection,
        private ?SortConfig $sortConfig = null,
        private int $pageSize = 10,
        private array $queuedFilters = []
    ) {
        $this->source = $source;
    }

    /**
     * Create Filtron from array or iterable.
     *
     * @throws Exception
     */
    public static function make(
        DataLoader $dataLoader,
        FieldConfigCollection $fieldCollection,
        ?SortConfig $sortConfig = null,
        int $pageSize = 10,
        array $queuedFilters = []
    ): self {

        $originalData = $dataLoader->getIterator();

        return new self(
            source: [],
            originalData: $originalData,
            filteredData: $originalData,
            dataLoader: $dataLoader,
            fieldCollection: $fieldCollection,
            sortConfig: $sortConfig,
            pageSize: $pageSize,
            queuedFilters: $queuedFilters
        );
    }

    /**
     * Filter items using field, operator, and value
     * Queues filters for optimized application during iteration.
     *
     * @param string $field Field name (supports dot notation)
     *
     * @throws QueryException
     */
    public function where( string $field, ComparisonEnum $operator, mixed $value = null ): self {
        // Queue the filter instead of immediately applying it
        $queuedFilters = $this->queuedFilters;
        $queuedFilters[] = [
            'field' => $field,
            'operator' => $operator,
            'value' => $value,
        ];

        return new self(
            source: [],
            originalData: $this->originalData,
            filteredData: $this->filteredData,
            dataLoader: $this->dataLoader,
            fieldCollection: $this->fieldCollection,
            sortConfig: $this->sortConfig,
            queuedFilters: $queuedFilters
        );
    }

    /**
     * Filter using custom callback.
     */
    public function whereCallback( callable $callback ): self {
        $currentSource = $this->source;
        $newSource = static fn () => new CallbackFilterIterator(
            iterator: ResolveIterator::resolveIterator( source: $currentSource ),
            callback: $callback
        );

        return new self(
            source: $newSource,
            originalData: $this->originalData,
            filteredData: $this->filteredData,
            dataLoader: $this->dataLoader,
            fieldCollection: $this->fieldCollection,
            sortConfig: $this->sortConfig,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Transform each item using callback.
     *
     * Example: ->map(fn($item) => ['id' => $item['id'], 'name' => $item['name']])
     *
     * @throws Exception
     */
    #[Deprecated]
    public function map( callable $callback ): self {

        return new self(
            source: ResolveIterator::mapIterator( $callback, $this->source ),
            originalData: $this->originalData,
            filteredData: $this->filteredData,
            dataLoader: $this->dataLoader,
            fieldCollection: $this->fieldCollection,
            sortConfig: $this->sortConfig,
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
        $newSource = static function () use ( $currentSource, $callback ): Generator {
            foreach ( ResolveIterator::resolveIterator( source: $currentSource ) as $key => $value ) {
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
            originalData: $this->originalData,
            filteredData: $this->filteredData,
            dataLoader: $this->dataLoader,
            fieldCollection: $this->fieldCollection,
            sortConfig: $this->sortConfig,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Extract a single field from each item (using dot notation).
     *
     * Example: Extract all image URLs
     * ->pluck('content.image.filename')
     *
     * @throws Exception
     */
    public function pluck( string $field ): self {
        return $this->map( callback: static fn ( $item ) => ValueExtractor::get(
            item: $item,
            path: $field
        ) );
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
                items: ResolveIterator::resolveIterator( source: $currentSource ),
                depth: $depth
            );
        };

        return new self(
            source: $newSource,
            originalData: $this->originalData,
            filteredData: $this->filteredData,
            dataLoader: $this->dataLoader,
            fieldCollection: $this->fieldCollection,
            sortConfig: $this->sortConfig,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Select specific fields from each item (like SQL SELECT).
     *
     * Example: ->select('id', 'name', 'content.image.filename')
     *
     * @throws Exception
     */
    #[Deprecated]
    public function select( string ...$fields ): self {
        return $this->map( static function ( $item ) use ( $fields ) {
            $result = [];

            foreach ( $fields as $field ) {
                $result[$field] = ValueExtractor::get(
                    item: $item,
                    path: $field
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
        $newSource = static fn () => new LimitIterator(
            iterator: ResolveIterator::resolveIterator( source: $currentSource ),
            offset: max( 0, $count )
        );

        return new self(
            source: $newSource,
            originalData: $this->originalData,
            filteredData: $this->filteredData,
            dataLoader: $this->dataLoader,
            fieldCollection: $this->fieldCollection,
            sortConfig: $this->sortConfig,
            queuedFilters: $this->queuedFilters
        );
    }

    /**
     * Take only N items
     * Uses LimitIterator.
     */
    public function take( int $count ): self {
        $currentSource = $this->source;
        $newSource = static fn () => new LimitIterator(
            iterator: ResolveIterator::resolveIterator( $currentSource ),
            offset: 0,
            limit: max( 0, $count )
        );

        return new self(
            source: $newSource,
            originalData: $this->originalData,
            filteredData: $this->filteredData,
            dataLoader: $this->dataLoader,
            fieldCollection: $this->fieldCollection,
            sortConfig: $this->sortConfig,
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
            originalData: $this->originalData,
            filteredData: $this->filteredData,
            dataLoader: $this->dataLoader,
            fieldCollection: $this->fieldCollection,
            sortConfig: new SortConfig(
                field: $field,
                direction: $direction
            ),
            queuedFilters: $this->queuedFilters
        );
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
     * Applies queued filters to the data.
     *
     * @return Traversable<int, mixed>
     *
     * @throws Exception
     */
    public function getIterator(): Traversable {
        $iterator = ResolveIterator::resolveIterator( $this->source );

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
     * Apply queued filters.
     *
     * @param array<int, array{field: string, operator: ComparisonEnum, value: mixed}> $filters
     */
    private function applyOptimizedFilters( Iterator $iterator, array $filters ): Iterator {
        // Apply filters
        $filteredIterator = $iterator;

        foreach ( $filters as $filter ) {
            $filteredIterator = new CallbackFilterIterator(
                iterator: $filteredIterator,
                callback: static function ( $item ) use ( $filter ) {
                    $fieldValue = ValueExtractor::get(
                        item: $item,
                        path: $filter['field']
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

        uasort( array: $items, callback: static function ( $a, $b ) use ( $field, $multiplier ) {
            $valueA = ValueExtractor::get(
                item: $a,
                path: $field
            );
            $valueB = ValueExtractor::get(
                item: $b,
                path: $field
            );

            // Handle null values: nulls should always be sorted last regardless of direction
            if ( null === $valueA && null === $valueB ) {
                // Both are null, maintain relative order
                return 0;
            }

            if ( null === $valueA ) {
                // Only valueA is null, put it last regardless of sort direction
                return 1; // positive value means $valueA is greater (last)
            }

            if ( null === $valueB ) {
                // Only valueB is null, put it last regardless of sort direction
                return -1; // negative value means $valueB is greater (last)
            }

            // Both values are non-null, use standard comparison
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
