<?php

declare( strict_types=1 );

use Filtron\Enums\ComparisonEnum;
use Filtron\Filtron;
use Filtron\Tests\DataProviders\LoadsJsonTestDataTrait;

uses( LoadsJsonTestDataTrait::class );

test( 'test fromJson with simple array data', static function (): void {
    // Test with a simple array JSON
    $simpleArrayJson = json_encode( [['id' => 1, 'name' => 'Test'], ['id' => 2, 'name' => 'Test2']] );
    $collection = Filtron::fromJson( $simpleArrayJson );

    // Test filtering
    $filtered = $collection->where( 'id', ComparisonEnum::Equals, 1 )->first();
    expect( $filtered['name'] )->toBe( 'Test' );
} );

test( 'test fromJson with commits data (array structure)', static function (): void {
    $json = file_get_contents( __DIR__.'/../data/commits-10-p1.json' );

    // For array JSON, we can use it directly with fromJson
    $commitsCollection = Filtron::fromJson( $json );

    // Test filtering by author name
    $commitsByRobert = $commitsCollection->where( 'commit.author.name', ComparisonEnum::Equals, 'Robert Butti' )->toArray();
    expect( count( $commitsByRobert ) )->toBeGreaterThan( 0 );
} );

test( 'test manual handling of nested JSON structures', function (): void {
    // Example of how to handle nested JSON like the posts data using cached data
    $postsCollection = $this->getPostsData();

    // Test filtering by id
    $firstPost = $postsCollection->where( 'id', ComparisonEnum::Equals, 1 )->first();
    expect( $firstPost['title'] )->toBe( 'His mother had always taught him' );
} );
