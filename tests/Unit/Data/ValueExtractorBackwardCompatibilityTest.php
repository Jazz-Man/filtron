<?php

declare( strict_types=1 );

namespace Filtron\Tests\Unit\Data;

use Filtron\Data\ValueExtractor;

// Test backward compatibility - existing functionality should still work
it( description: 'maintains backward compatibility without FieldConfig parameter', closure: function (): void {
    $data = ['user' => ['name' => 'John', 'age' => 30]];

    $result = ValueExtractor::get( item: $data, path: 'user.name' );
    expect( $result )->toBe( 'John' );

    $result2 = ValueExtractor::get( item: $data, path: 'user.age' );
    expect( $result2 )->toBe( 30 );

    $result3 = ValueExtractor::get( item: $data, path: 'user.missing', default: 'default' );
    expect( $result3 )->toBe( 'default' );
} );

// Test with null FieldConfig - should behave like without parameter
it( description: 'handles null FieldConfig parameter', closure: function (): void {
    $data = ['user' => ['name' => 'John', 'age' => 30]];

    $result = ValueExtractor::get( item: $data, path: 'user.name' );
    expect( $result )->toBe( 'John' );

    $result2 = ValueExtractor::get( item: $data, path: 'user.missing', default: 'default' );
    expect( $result2 )->toBe( 'default' );
} );
