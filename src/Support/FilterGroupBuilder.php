<?php

declare( strict_types=1 );

namespace Filtron\Support;

use Filtron\Constants\WhereInterface;
use Filtron\Dto\GroupFilterDto;
use Filtron\Enums\ComparisonEnum;
use Filtron\Enums\GroupRelationEnum;
use Filtron\Traits\WhereTrait;

/**
 * Builder for creating filter groups
 * Used internally by Filtron to collect filters within a group.
 */
final class FilterGroupBuilder implements WhereInterface {

    use WhereTrait;

    /**
     * @var GroupFilterDto[]
     */
    private array $filters = [];

    public function __construct(
        private readonly GroupRelationEnum $relation
    ) {}

    /**
     * Add a filter to this group.
     */
    public function where( string $field, ComparisonEnum $operator, mixed $value = null ): self {

        // Store filter
        $this->filters[] = new GroupFilterDto( field: $field, comparison: $operator, values: $value );

        return $this;
    }

    /**
     * Evaluate if an item matches this group's filters.
     *
     * @param mixed $item The item to evaluate
     */
    public function matches( mixed $item ): bool {
        if ( empty( $this->filters ) ) {
            return true;
        }

        $results = [];

        foreach ( $this->filters as $filter ) {
            // Look up FieldConfig if field configs are available

            $fieldValue = ValueExtractor::get( item: $item, path: $filter->field );

            $results[] = $filter->comparison->compare(
                subject: $fieldValue,
                reference: $filter->values
            );
        }

        return match ( $this->relation ) {
            GroupRelationEnum::OR => \in_array( needle: true, haystack: $results, strict: true ), // At least one true
            GroupRelationEnum::XOR => \count( array_filter( $results ) ) === 1, // Exactly one true
            GroupRelationEnum::AND => ! \in_array( needle: false, haystack: $results, strict: true ), // All true
        };
    }

    /**
     * Get the relation type.
     */
    public function getRelation(): GroupRelationEnum {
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
