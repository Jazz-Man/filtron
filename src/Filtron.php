<?php

declare( strict_types=1 );

namespace Filtron;

use ArrayIterator;
use CallbackFilterIterator;
use Exception;
use Filtron\Collections\FieldConfigCollection;
use Filtron\Constants\WhereInterface;
use Filtron\Dto\DataObject;
use Filtron\Dto\QueuedFilterDto;
use Filtron\Enums\ComparisonEnum;
use Filtron\Exceptions\QueryException;
use Filtron\NewMvp\FilteredResult;
use Filtron\Support\DataLoader;
use Filtron\Support\ResolveIterator;
use Filtron\Support\SortConfig;
use Filtron\Support\TypeValidator;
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
final class Filtron implements IteratorAggregate, WhereInterface {

    use WhereGroupTrait;
    use WhereTrait;

    private int $totalPages;

    /**
     * Private constructor - use static factory methods.
     *
     * @param array<int, QueuedFilterDto> $queuedFilters
     */
    private function __construct(
        private readonly ArrayIterator $originalData,
        private ArrayIterator $filteredData,
        private readonly DataLoader $dataLoader,
        private readonly FieldConfigCollection $fieldCollection,
        private ?SortConfig $sortConfig = null,
        private readonly int $pageSize = 10,
        private array $queuedFilters = [],
    ) {
        $this->updateTotalPages();
    }

    /**
     * Create Filtron from array or iterable.
     *
     * @throws Exception
     */
    public static function make(
        DataLoader $dataLoader,
        FieldConfigCollection $fieldCollection,
        int $pageSize = 10,
    ): self {

        $originalData = $dataLoader->getIterator();

        return new self(
            originalData: $originalData,
            filteredData: $originalData,
            dataLoader: $dataLoader,
            fieldCollection: $fieldCollection,
            pageSize: $pageSize,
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

        $fieldConfig = $this->fieldCollection->get( $field );

        // Queue the filter instead of immediately applying it
        $queuedFilters = $this->queuedFilters;

        $filteredResult = new CallbackFilterIterator(
            $this->filteredData,
            static fn ( DataObject $row ) => $operator->compare( $row->{$fieldConfig->name}, $value )
        );

        $filteredData = new ArrayIterator();

        foreach ( $filteredResult as $item ) {
            $filteredData->append( $item );
        }

        return new self(
            originalData: $this->originalData,
            filteredData: $filteredData,
            dataLoader: $this->dataLoader,
            fieldCollection: $this->fieldCollection,
            sortConfig: $this->sortConfig,
            queuedFilters: $queuedFilters,
        );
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
            originalData: $this->originalData,
            filteredData: $this->filteredData,
            dataLoader: $this->dataLoader,
            fieldCollection: $this->fieldCollection,
            sortConfig: new SortConfig(
                field: $field,
                direction: $direction
            ),
            queuedFilters: $this->queuedFilters,
        );
    }

    /**
     * Execute callback for each item (side effects).
     *
     * @throws Exception
     */
    #[Deprecated]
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
    #[Deprecated]
    public function getIterator(): Traversable {

        $iterator = ResolveIterator::resolveIterator( $this->filteredData );

        // Apply queued filters in optimized order (regular before external)
        if ( ! empty( $this->queuedFilters ) ) {
            $iterator = $this->applyOptimizedFilters(
                iterator: $iterator,
                filters: $this->queuedFilters
            );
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
     * @throws Exception
     */
    public function getPage( int $page ): FilteredResult {
        if ( ! TypeValidator::between( $page, 1, $this->totalPages ) ) {

            throw new Exception( \sprintf( 'Page must be between 1 and %d', $this->totalPages ) );
        }

        $currentPage = (int) max( 1, min( $page, $this->totalPages ) );

        $offset = ( $currentPage - 1 ) * $this->pageSize;

        $data = new ArrayIterator();

        $limit = new LimitIterator(
            iterator: $this->filteredData,
            offset: $offset,
            limit: $this->pageSize
        );

        foreach ( $limit as $item ) {
            $data->append( $item );
        }

        return new FilteredResult(
            currentPage: $currentPage,
            totalPages: $this->totalPages,
            totalItems: $this->filteredData->count(),
            pageSize: $this->pageSize,
            offset: $offset,
            hasPrevious: 1 < $currentPage,
            hasNext: $currentPage < $this->totalPages,
            previousPage: 1 < $currentPage ? $currentPage - 1 : null,
            nextPage: $currentPage < $this->totalPages ? $currentPage + 1 : null,
            itemsOnPage: $data->count(),
            fromItem: $offset + 1,
            toItem: min( $offset + $this->pageSize, $this->filteredData->count() ),
            data: (array) $data
        );
    }

    private function updateTotalPages(): void {
        $this->totalPages = (int) max( 1, ceil( $this->filteredData->count() / $this->pageSize ) );

    }

    /**
     * Apply queued filters.
     *
     * @param array<int, QueuedFilterDto> $filters
     *
     * @throws Exception
     */
    #[Deprecated]
    private function applyOptimizedFilters( Iterator $iterator, array $filters ): Iterator {
        // Apply filters
        $filteredIterator = $iterator;

        foreach ( $filters as $filter ) {
            if ( ! $filter instanceof QueuedFilterDto ) {

                throw new Exception( 'QueuedFilterDto is not supported' );
            }
            $filteredIterator = new CallbackFilterIterator(
                iterator: $filteredIterator,
                callback: static function ( $item ) use ( $filter ) {
                    $fieldValue = ValueExtractor::get(
                        item: $item,
                        path: $filter->field
                    );

                    return $filter->operator->compare( $fieldValue, $filter->value );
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
}
