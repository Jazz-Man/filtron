<?php

declare( strict_types=1 );

use Filtron\Enums\ComparisonEnum;
use Filtron\Filtron;
use Filtron\Tests\DataProviders\LoadsJsonTestDataTrait;

uses( LoadsJsonTestDataTrait::class );

test( 'test fromJson with simple array data', function (): void {
    // Test with a simple array JSON
    $simpleArrayJson = json_encode( [['id' => 1, 'name' => 'Test'], ['id' => 2, 'name' => 'Test2']] );
    $collection = Filtron::fromJson( $simpleArrayJson );

    // Test basic count
    expect( $collection->count() )->toBe( 2 );

    // Test filtering
    $filtered = $collection->where( 'id', ComparisonEnum::Equals, 1 )->first();
    expect( $filtered['name'] )->toBe( 'Test' );
} );

test( 'test fromJson with commits data (array structure)', function (): void {
    $json = file_get_contents( __DIR__.'/../data/commits-10-p1.json' );

    // For array JSON, we can use it directly with fromJson
    $commitsCollection = Filtron::fromJson( $json );

    // Test basic count
    expect( $commitsCollection->count() )->toBeGreaterThan( 0 );

    // Test filtering by author name
    $commitsByRobert = $commitsCollection->where( 'commit.author.name', ComparisonEnum::Equals, 'Robert Butti' )->toArray();
    expect( count( $commitsByRobert ) )->toBeGreaterThan( 0 );
} );

test( 'test manual handling of nested JSON structures', function (): void {
    // Example of how to handle nested JSON like the posts data using cached data
    $postsCollection = $this->getPostsData();

    // Test basic count
    expect( $postsCollection->count() )->toBe( 30 );

    // Test filtering by id
    $firstPost = $postsCollection->where( 'id', ComparisonEnum::Equals, 1 )->first();
    expect( $firstPost['title'] )->toBe( 'His mother had always taught him' );
} );
