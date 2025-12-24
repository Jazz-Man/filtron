<?php

declare( strict_types=1 );

namespace Filtron\Traits;

use CallbackFilterIterator;
use Closure;
use Filtron\Enums\GroupRelationEnum;
use Filtron\Support\FilterGroupBuilder;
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

        // Wrap in CallbackFilterIterator
        $newSource = static fn () => new CallbackFilterIterator(
            iterator: ResolveIterator::resolveIterator( $this->filteredData ),
            callback: static fn ( $item ) => $builder->matches( item: $item )
        );

        return new self(
            source: [],
            originalData: $this->originalData,
            filteredData: $newSource,
            dataLoader: $this->dataLoader,
            fieldCollection: $this->fieldCollection,
            sortConfig: $this->sortConfig,
            queuedFilters: $this->queuedFilters
        );
    }
}
