<?php

namespace Filtron\Query\Constraint;

interface ComparisonConstants {

    public const EQUALS = '=';
    public const NOT_EQUALS = '!=';
    public const NOT_EQUALS_ALT = '<>';
    public const GREATER_THAN = '>';
    public const GREATER_THAN_OR_EQUAL = '>=';
    public const LESSER_THAN = '<';
    public const LESSER_THAN_OR_EQUAL = '<=';
    public const BETWEEN = 'BETWEEN';
    public const NOT_BETWEEN = 'NBETWEEN';
    public const REGEXP = 'REGEXP';
    public const NOT_REGEXP = 'NREGEXP';
    public const IN = 'IN';
    public const NOT_IN = 'NIN';
    public const CONTAINS = 'CONTAINS';
    public const NOT_CONTAIN = 'NCONTAIN';
    public const STARTS_WITH = 'STARTS_WITH';
    public const ENDS_WITH = 'ENDS_WITH';
    public const IS_NULL = 'IS_NULL';
    public const IS_NOT_NULL = 'IS_NOT_NULL';
    public const IS_INT = 'IS_INT';
    public const IS_FLOAT = 'IS_FLOAT';
    public const IS_NUMERIC = 'IS_NUMERIC';
    public const IS_NOT_INT = 'IS_NOT_INT';
    public const IS_NOT_FLOAT = 'IS_NOT_FLOAT';
    public const IS_NOT_NUMERIC = 'IS_NOT_NUMERIC';
}
