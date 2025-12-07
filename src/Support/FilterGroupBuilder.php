<?php

declare( strict_types=1 );

namespace Filtron\Support;

use Filtron\Dto\GroupFilterDto;
use Filtron\Enums\Comparison;
use Filtron\Enums\GroupRelation;

/**
 * Builder for creating filter groups
 * Used internally by Filtron to collect filters within a group.
 */
class FilterGroupBuilder {

    /**
     * @var GroupFilterDto[]
     */
    private array $filters = [];

    public function __construct(
        private readonly GroupRelation $relation
    ) {}

    /**
     * Add a filter to this group.
     */
    public function where( string $field, Comparison|string $operator, mixed $value = null ): self {

        // Store filter
        $this->filters[] = new GroupFilterDto( field: $field, comparison: $operator, values: $value );

        return $this;
    }

    /**
     * Helper methods for common filters.
     */
    public function whereNull( string $field ): self {
        return $this->where( $field, Comparison::IsNull );
    }

    public function whereNotNull( string $field ): self {
        return $this->where( $field, Comparison::IsNotNull );
    }

    public function whereIn( string $field, array $values ): self {
        return $this->where( $field, Comparison::In, $values );
    }

    public function whereBetween( string $field, mixed $min, mixed $max ): self {
        return $this->where( $field, Comparison::Between, [$min, $max] );
    }

    public function whereInt( string $field ): self {
        return $this->where( $field, Comparison::IsInt );
    }

    public function whereFloat( string $field ): self {
        return $this->where( $field, Comparison::IsFloat );
    }

    public function whereNumeric( string $field ): self {
        return $this->where( $field, Comparison::IsNumeric );
    }

    /**
     * Evaluate if an item matches this group's filters.
     */
    public function matches( mixed $item ): bool {
        if ( empty( $this->filters ) ) {
            return true;
        }

        $results = [];

        foreach ( $this->filters as $filter ) {
            $results[] = $filter->comparison->compare(
                ValueExtractor::get( $item, $filter->field ),
                $filter->values
            );
        }

        return match ( $this->relation ) {
            GroupRelation::OR => \in_array( true, $results, true ), // At least one true
            GroupRelation::XOR => \count( array_filter( $results ) ) === 1, // Exactly one true
            GroupRelation::AND => ! \in_array( false, $results, true ), // All true
        };
    }

    /**
     * Get the relation type.
     */
    public function getRelation(): GroupRelation {
        return $this->relation;
    }

    /**
     * Get all filters in this group.
     */
    public function getFilters(): array {
        return $this->filters;
    }

    /**
     * Check if group has any filters.
     */
    public function isEmpty(): bool {
        return empty( $this->filters );
    }
}
