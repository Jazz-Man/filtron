<?php

declare( strict_types=1 );

namespace Filtron\Filtering;

use Filtron\Core\Filtron;
use Filtron\Exceptions\QueryException;

trait WhereTrait {

    /**
         * @throws QueryException
         */
    public function whereNull( string $field ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::IsNull );
    }

    /**
     * @throws QueryException
     */
    public function whereNotNull( string $field ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::IsNotNull );
    }

    /**
     * @throws QueryException
     */
    public function whereIn( string $field, array $values ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::In, $values );
    }

    /**
     * @throws QueryException
     */
    public function whereNotIn( string $field, array $values ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::NotIn, $values );
    }

    /**
     * @throws QueryException
     */
    public function whereBetween( string $field, mixed $min, mixed $max ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::Between, [$min, $max] );
    }

    /**
     * @throws QueryException
     */
    public function whereInt( string $field ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::IsInt );
    }

    /**
     * @throws QueryException
     */
    public function whereNumeric( string $field ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::IsNumeric );
    }

    /**
     * Aliases for API consistency with Filtron class.
     *
     * @throws QueryException
     */
    public function whereIsInt( string $field ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::IsInt );
    }

    /**
     * @throws QueryException
     */
    public function whereIsFloat( string $field ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::IsFloat );
    }

    public function whereFloat( string $field ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::IsFloat );
    }

    /**
     * @throws QueryException
     */
    public function whereIsNumeric( string $field ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::IsNumeric );
    }

    /**
     * @throws QueryException
     */
    public function whereNotBetween( string $field, mixed $min, mixed $max ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::NotBetween, [$min, $max] );
    }

    /**
     * @throws QueryException
     */
    public function whereRegexp( string $field, string $pattern ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::Regexp, $pattern );
    }

    /**
     * @throws QueryException
     */
    public function whereNotRegexp( string $field, string $pattern ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::NotRegexp, $pattern );
    }

    /**
     * @throws QueryException
     */
    public function whereContains( string $field, string $substring ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::Contains, $substring );
    }

    /**
     * @throws QueryException
     */
    public function whereNotContains( string $field, string $substring ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::NotContain, $substring );
    }

    /**
     * @throws QueryException
     */
    public function whereStartsWith( string $field, string $substring ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::StartsWith, $substring );
    }

    /**
     * @throws QueryException
     */
    public function whereEndsWith( string $field, string $substring ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::EndsWith, $substring );
    }

    /**
     * @throws QueryException
     */
    public function whereIsNotInt( string $field ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::IsNotInt );
    }

    /**
     * @throws QueryException
     */
    public function whereIsNotFloat( string $field ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::IsNotFloat );
    }

    /**
     * @throws QueryException
     */
    public function whereIsNotNumeric( string $field ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::IsNotNumeric );
    }

    /**
     * @throws QueryException
     */
    public function whereGreaterThan( string $field, mixed $value ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::GreaterThan, $value );
    }

    /**
     * @throws QueryException
     */
    public function whereGreaterThanOrEqual( string $field, mixed $value ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::GreaterThanOrEqual, $value );
    }

    /**
     * @throws QueryException
     */
    public function whereLesserThan( string $field, mixed $value ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::LesserThan, $value );
    }

    /**
     * @throws QueryException
     */
    public function whereLesserThanOrEqual( string $field, mixed $value ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::LesserThanOrEqual, $value );
    }

    /**
     * @throws QueryException
     */
    public function whereEquals( string $field, mixed $value ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::Equals, $value );
    }

    /**
     * @throws QueryException
     */
    public function whereNotEquals( string $field, mixed $value ): FilterGroupBuilder|Filtron {
        return $this->where( $field, ComparisonEnum::NotEquals, $value );
    }
}
