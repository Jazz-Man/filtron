<?php

namespace Filtron\Traits;

use Filtron\Enums\Comparison;
use Filtron\Exceptions\QueryException;

trait WhereTrait {

    /**
         * @throws QueryException
         */
    public function whereNull( string $field ): self {
        return $this->where(  $field, Comparison::IsNull );
    }

    /**
     * @throws QueryException
     */
    public function whereNotNull( string $field ): self {
        return $this->where( $field, Comparison::IsNotNull );
    }

    /**
     * @throws QueryException
     */
    public function whereIn( string $field, array $values ): self {
        return $this->where( $field, Comparison::In, $values );
    }

    /**
     * @throws QueryException
     */
    public function whereNotIn( string $field, array $values ): self {
        return $this->where( $field, Comparison::NotIn, $values );
    }

    /**
     * @throws QueryException
     */
    public function whereBetween( string $field, mixed $min, mixed $max ): self {
        return $this->where( $field, Comparison::Between, [$min, $max] );
    }

    /**
     * @throws QueryException
     */
    public function whereInt( string $field ): self {
        return $this->where( $field, Comparison::IsInt );
    }

    /**
     * @throws QueryException
     */
    public function whereNumeric( string $field ): self {
        return $this->where( $field, Comparison::IsNumeric );
    }

    /**
     * Aliases for API consistency with Filtron class.
     *
     * @throws QueryException
     */
    public function whereIsInt( string $field ): self {
        return $this->where( $field, Comparison::IsInt );
    }

    /**
     * @throws QueryException
     */
    public function whereIsFloat( string $field ): self {
        return $this->where( $field, Comparison::IsFloat );
    }
    
    public function whereFloat( string $field ): self {
        return $this->where( $field, Comparison::IsFloat );
    }

    /**
     * @throws QueryException
     */
    public function whereIsNumeric( string $field ): self {
        return $this->where( $field, Comparison::IsNumeric );
    }

    /**
     * @throws QueryException
     */
    public function whereNotBetween( string $field, mixed $min, mixed $max ): self {
        return $this->where( $field, Comparison::NotBetween, [$min, $max] );
    }

    /**
     * @throws QueryException
     */
    public function whereRegexp( string $field, string $pattern ): self {
        return $this->where( $field, Comparison::Regexp, $pattern );
    }

    /**
     * @throws QueryException
     */
    public function whereNotRegexp( string $field, string $pattern ): self {
        return $this->where( $field, Comparison::NotRegexp, $pattern );
    }

    /**
     * @throws QueryException
     */
    public function whereContains( string $field, string $substring ): self {
        return $this->where( $field, Comparison::Contains, $substring );
    }

    /**
     * @throws QueryException
     */
    public function whereNotContains( string $field, string $substring ): self {
        return $this->where( $field, Comparison::NotContain, $substring );
    }

    /**
     * @throws QueryException
     */
    public function whereStartsWith( string $field, string $substring ): self {
        return $this->where( $field, Comparison::StartsWith, $substring );
    }

    /**
     * @throws QueryException
     */
    public function whereEndsWith( string $field, string $substring ): self {
        return $this->where( $field, Comparison::EndsWith, $substring );
    }

    /**
     * @throws QueryException
     */
    public function whereIsNotInt( string $field ): self {
        return $this->where( $field, Comparison::IsNotInt );
    }

    /**
     * @throws QueryException
     */
    public function whereIsNotFloat( string $field ): self {
        return $this->where( $field, Comparison::IsNotFloat );
    }

    /**
     * @throws QueryException
     */
    public function whereIsNotNumeric( string $field ): self {
        return $this->where( $field, Comparison::IsNotNumeric );
    }

    /**
     * @throws QueryException
     */
    public function whereGreaterThan( string $field, mixed $value ): self {
        return $this->where( $field, Comparison::GreaterThan, $value );
    }

    /**
     * @throws QueryException
     */
    public function whereGreaterThanOrEqual( string $field, mixed $value ): self {
        return $this->where( $field, Comparison::GreaterThanOrEqual, $value );
    }

    /**
     * @throws QueryException
     */
    public function whereLesserThan( string $field, mixed $value ): self {
        return $this->where( $field, Comparison::LesserThan, $value );
    }

    /**
     * @throws QueryException
     */
    public function whereLesserThanOrEqual( string $field, mixed $value ): self {
        return $this->where( $field, Comparison::LesserThanOrEqual, $value );
    }

    /**
     * @throws QueryException
     */
    public function whereEquals( string $field, mixed $value ): self {
        return $this->where( $field, Comparison::Equals, $value );
    }

    /**
     * @throws QueryException
     */
    public function whereNotEquals( string $field, mixed $value ): self {
        return $this->where( $field, Comparison::NotEquals, $value );
    }
}
