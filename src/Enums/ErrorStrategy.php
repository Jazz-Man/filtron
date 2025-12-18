<?php

declare( strict_types=1 );

namespace Filtron\Enums;

use JetBrains\PhpStorm\Deprecated;

/**
 * Strategy for handling type validation errors during deserialization.
 */
#[Deprecated( 'Use validation methods in FieldConfigDto instead' )]
enum ErrorStrategy: string {

    /**
     * Use default value specified in MapField attribute.
     */
    case UseDefault = 'use_default';

    /**
     * Skip this property (leave uninitialized).
     */
    case Skip = 'skip';

    /**
     * Throw exception on validation error.
     */
    case Throw = 'throw';
}
