<?php

namespace Filtron;

use ArrayIterator;
use Exception;
use Filtron\Collections\FieldConfigCollection;
use Filtron\Dto\DataObject;
use Filtron\NewMvp\FilteredResult;
use Filtron\Support\TypeValidator;
use JetBrains\PhpStorm\Deprecated;
use LimitIterator;

#[Deprecated('It is necessary to migrate or adapt the main Filtron class to new conditions of use.')]
final class FiltronNewMvp {

    /**
     * @var ArrayIterator<DataObject>
     */
    private ArrayIterator $filteredData;

    private int $totalPages;

    /**
     * @throws Exception
     */
    public function __construct( private readonly ArrayIterator $originalData, private readonly FieldConfigCollection $fieldCollection, private readonly int $pageSize = 10 ) {

        $this->filteredData = $this->originalData;

        $this->updateTotalPages();
    }

    /**
     * @return $this
     *
     * @throws Exception
     */
    public function whereEquals( string $fieldName, mixed $value ): self {

        $fieldConfig = $this->fieldCollection->get( $fieldName );

        $res = new ArrayIterator( [] );

        /** @var DataObject $row */
        foreach ( $this->filteredData as $row ) {
            $rowValue = $row->{$fieldConfig->name};

            if ( null === $rowValue ) {
                continue;
            }

            if ( $rowValue === $value ) {
                $res->append( $row );
            }
        }

        $this->filteredData = $res;

        $this->updateTotalPages();

        return $this;
    }

    /**
     * @return $this
     *
     * @throws Exception
     */
    public function whereGreaterThan( string $fieldName, int $value ): self {
        $fieldConfig = $this->fieldCollection->get( $fieldName );

        $res = new ArrayIterator( [] );

        /** @var DataObject $row */
        foreach ( $this->filteredData as $row ) {
            $rowValue = $row->{$fieldConfig->name};

            if ( null === $rowValue ) {
                continue;
            }

            if ( $rowValue > $value ) {
                $res->append( $row );
            }
        }

        $this->filteredData = $res;

        $this->updateTotalPages();

        return $this;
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
        $this->totalPages = max( 1, ceil( $this->filteredData->count() / $this->pageSize ) );

    }
}
