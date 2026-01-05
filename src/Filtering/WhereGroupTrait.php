<?php

declare( strict_types=1 );

namespace Filtron\Filtering;

use ArrayIterator;
use CallbackFilterIterator;
use Closure;
use Filtron\Grouping\GroupRelationEnum;
use Filtron\Support\ResolveIterator;

trait WhereGroupTrait {

    /**
         * Create an OR group - at least one filter must match.
         *
         * @param Closure(FilterGroupBuilder): void $callback
         */
    public function orGroup( Closure $callback ): self {
        return $this->filterGroup( relation: GroupRelationEnum::OR, callback: $callback );
    }

    /**
     * Create an XOR group - exactly one filter must match.
     *
     * @param Closure(FilterGroupBuilder): void $callback
     */
    public function xorGroup( Closure $callback ): self {
        return $this->filterGroup( relation: GroupRelationEnum::XOR, callback: $callback );
    }

    /**
     * Create an AND group - all filters must match.
     *
     * @param Closure(FilterGroupBuilder): void $callback
     */
    public function andGroup( Closure $callback ): self {
        return $this->filterGroup( relation: GroupRelationEnum::AND, callback: $callback );
    }

    /**
     * Create a filter group with specified relation.
     *
     * @param Closure(FilterGroupBuilder): void $callback
     */
    private function filterGroup( GroupRelationEnum $relation, Closure $callback ): self {
        // Build the group
        $builder = new FilterGroupBuilder( $relation );
        $callback( $builder );

        // If group is empty, return unchanged
        if ( $builder->isEmpty() ) {
            return $this;
        }

        // Create filtered result iterator
        $filteredResult = new CallbackFilterIterator(
            ResolveIterator::resolveIterator( $this->filteredData ),
            static fn ( $item ) => $builder->matches( item: $item )
        );

        // Convert to ArrayIterator to match constructor signature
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
        );
    }
}
