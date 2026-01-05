<?php

declare( strict_types=1 );

namespace Filtron\Tests\Unit\Core;

use Filtron\Data\FieldConfigDto;
use ReflectionClass;

// Simple test to check if the class exists
it( 'can instantiate FieldConfig', function (): void {
    $reflection = new ReflectionClass( FieldConfigDto::class );
    expect( $reflection->getName() )->toBe( FieldConfigDto::class );
} );
