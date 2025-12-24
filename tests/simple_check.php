<?php

use Filtron\Dto\FieldConfigDto;

// Simple test to check if the class exists
it( 'can instantiate FieldConfig', static function (): void {
    $reflection = new ReflectionClass( FieldConfigDto::class );
    expect( $reflection->getName() )->toBe( FieldConfigDto::class );
} );
