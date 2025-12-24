<?php

declare( strict_types=1 );

use Filtron\Enums\ComparisonEnum;
use Filtron\Tests\DataProviders\LoadsJsonTestDataTrait;

uses( LoadsJsonTestDataTrait::class );

test( 'test manual handling of nested JSON structures', function (): void {
    // Example of how to handle nested JSON like the posts data using cached data
    $postsCollection = $this->getPostsData();

    // Test filtering by id
    $firstPost = $postsCollection->where( 'id', ComparisonEnum::Equals, 1 )->first();
    expect( $firstPost['title'] )->toBe( 'His mother had always taught him' );
} );
