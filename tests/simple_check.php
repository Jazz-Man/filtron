<?php

use Filtron\Data\FieldConfigDto;

// Simple test to check if the class exists
it( 'can instantiate FieldConfig', function (): void {
    $reflection = new ReflectionClass( FieldConfigDto::class );
    expect( $reflection->getName() )->toBe( FieldConfigDto::class );
} );
