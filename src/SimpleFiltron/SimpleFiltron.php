<?php

namespace Filtron\SimpleFiltron;

use Exception;
use Filtron\Dto\DataObject;
use JetBrains\PhpStorm\Deprecated;

#[Deprecated]
class SimpleFiltron {

    /**
     * @var array<string, FieldConfig>
     */
    private array $fieldConfig = [];

    private array $originalData = [];

    private array $filteredData = [];

    public function __construct( FiltronConfigData $config, protected ?int $pageSize = 10 ) {
        foreach ( $config->fieldConfig as $fieldConfig ) {
            $this->fieldConfig[ $fieldConfig->getName() ] = $fieldConfig;
        }
        $this->originalData = $config->fieldData;
        $this->filteredData = $this->originalData;
    }

    /**
     * @throws Exception
     */
    public function whereGreaterThan( string $fieldName, int $value ): self {
        $fieldConfig = $this->getFieldConfig( $fieldName );
        $this->filteredData = array_filter(
            $this->filteredData,
            static function ( object $row ) use ( $value, $fieldConfig ) {
                $rowValue = $row->{$fieldConfig->getName()};

                if ( null === $rowValue ) {
                    // null values never match any filer
                    return false;
                }

                return $rowValue > $value;
            }
        );

        return $this;
    }

    /**
     * @throws Exception
     */
    public function whereSmallerThan( string $fieldName, int $value ): self {
        $fieldConfig = $this->getFieldConfig( $fieldName );
        $this->filteredData = array_filter(
            $this->filteredData,
            static function ( object $row ) use ( $value, $fieldConfig ) {
                $rowValue = $row->{$fieldConfig->getName()};

                if ( null === $rowValue ) {
                    // null values never match any filer
                    return false;
                }

                return $rowValue < $value;
            }
        );

        return $this;
    }

    /**
     * @throws Exception
     */
    public function whereEquals( string $fieldName, int $value ): self {
        $fieldConfig = $this->getFieldConfig( $fieldName );
        $this->filteredData = array_filter(
            $this->filteredData,
            static function ( object $row ) use ( $value, $fieldConfig ) {
                $rowValue = $row->{$fieldConfig->getName()};

                if ( null === $rowValue ) {
                    // null values never match any filer
                    return false;
                }

                return $rowValue === $value;
            }
        );

        return $this;
    }

    /**
     * @throws Exception
     */
    public function getFilteredData( int $page ): FilteredResult {
        if ( 1 > $page ) {
            throw new Exception( 'Page must be greater than 0.' );
        }
        $offset = ( $page - 1 ) * $this->pageSize;
        $filteredCount = \count( $this->filteredData );
        $totalPages = max( 1, ceil( $filteredCount / $this->pageSize ) );

        if ( $page > $totalPages ) {
            throw new Exception( "Page must be equal or less than {$totalPages}." );
        }

        return new FilteredResult(
            totalPages: $totalPages,
            pageSize: $this->pageSize,
            currentPage: $page,
            totalData: \count( $this->originalData ),
            filteredData: $filteredCount,
            data: array_map( static fn ( DataObject $row ) => $row->__entity, \array_slice( $this->filteredData, $offset, $this->pageSize ) )
        );
    }

    /**
     * @throws Exception
     */
    private function getFieldConfig( string $fieldName ): FieldConfig {
        if ( ! \array_key_exists( $fieldName, $this->fieldConfig ) ) {
            throw new Exception( "Field {$fieldName} does not exist." );
        }

        return $this->fieldConfig[ $fieldName ];
    }
}
