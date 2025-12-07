<?php

declare( strict_types=1 );

use Filtron\Enums\Comparison;
use Filtron\Filtron;

test( 'test fromJson with simple array data', function (): void {
    // Test with a simple array JSON
    $simpleArrayJson = json_encode( [['id' => 1, 'name' => 'Test'], ['id' => 2, 'name' => 'Test2']] );
    $collection = Filtron::fromJson( $simpleArrayJson );

    // Test basic count
    expect( $collection->count() )->toBe( 2 );

    // Test filtering
    $filtered = $collection->where( 'id', Comparison::Equals, 1 )->first();
    expect( $filtered['name'] )->toBe( 'Test' );
} );

test( 'test fromJson with commits data (array structure)', function (): void {
    $json = file_get_contents( __DIR__.'/../data/commits-10-p1.json' );

    // For array JSON, we can use it directly with fromJson
    $commitsCollection = Filtron::fromJson( $json );

    // Test basic count
    expect( $commitsCollection->count() )->toBeGreaterThan( 0 );

    // Test filtering by author name
    $commitsByRobert = $commitsCollection->where( 'commit.author.name', Comparison::Equals, 'Robert Butti' )->toArray();
    expect( count( $commitsByRobert ) )->toBeGreaterThan( 0 );
} );

test( 'test manual handling of nested JSON structures', function (): void {
    // Example of how to handle nested JSON like the posts data
    $json = file_get_contents( __DIR__.'/../data/dummy-posts-30.json' );
    $decoded = json_decode( $json, true );

    // Extract the nested "posts" array and use it
    $postsCollection = Filtron::make( $decoded['posts'] );

    // Test basic count
    expect( $postsCollection->count() )->toBe( 30 );

    // Test filtering by id
    $firstPost = $postsCollection->where( 'id', Comparison::Equals, 1 )->first();
    expect( $firstPost['title'] )->toBe( 'His mother had always taught him' );
} );
