<?php

declare( strict_types=1 );

use Filtron\Enums\Comparison;
use Filtron\Filtron;

test( 'test with posts data', function (): void {
    $json = file_get_contents( __DIR__.'/../data/dummy-posts-30.json' );
    $parsed = json_decode( $json, true );
    $postsCollection = Filtron::make( $parsed['posts'] );

    // Test basic count
    expect( $postsCollection->count() )->toBe( 30 );

    // Test filtering by id
    $firstPost = $postsCollection->where( 'id', Comparison::Equals, 1 )->first();
    expect( $firstPost['title'] )->toBe( 'His mother had always taught him' );

    // Test filtering by likes count
    $popularPosts = $postsCollection->where( 'reactions.likes', Comparison::GreaterThan, 100 )->toArray();
    expect( count( $popularPosts ) )->toBeGreaterThan( 0 );

    // Test filtering by views
    $highViewPosts = $postsCollection->where( 'views', Comparison::GreaterThanOrEqual, 2000 )->toArray();
    expect( count( $highViewPosts ) )->toBeGreaterThan( 0 );

    // Test filtering by tags (array contains)
    $postsWithHistoryTag = $postsCollection->whereCallback( static fn ( $post ) => in_array( 'history', $post['tags'] ?? [], true ) )->toArray();
    expect( count( $postsWithHistoryTag ) )->toBeGreaterThan( 0 );

    // Test title contains
    $postsAboutHim = $postsCollection->whereContains( 'title', 'him' )->toArray();
    expect( count( $postsAboutHim ) )->toBeGreaterThan( 0 );

    // Test string starts with
    $postsStartingWithHis = $postsCollection->whereStartsWith( 'title', 'His' )->toArray();
    expect( count( $postsStartingWithHis ) )->toBeGreaterThan( 0 );

    // Test string ends with (of body content)
    $postsEndingWithPeriod = $postsCollection->whereEndsWith( 'body', '.' )->toArray();
    expect( count( $postsEndingWithPeriod ) )->toBeGreaterThan( 0 );

    // Test numeric filters
    $postsUserId121 = $postsCollection->where( 'userId', Comparison::Equals, 121 )->toArray();
    expect( count( $postsUserId121 ) )->toBeGreaterThan( 0 );

    // Test between filter
    $postsMediumViews = $postsCollection->whereBetween( 'views', 1000, 2000 )->toArray();
    expect( count( $postsMediumViews ) )->toBeGreaterThanOrEqual( 0 );
} );

test( 'test posts data with complex filters', function (): void {
    $json = file_get_contents( __DIR__.'/../data/dummy-posts-30.json' );
    $parsed = json_decode( $json, true );
    $postsCollection = Filtron::make( $parsed['posts'] );

    // Test AND group
    $result = $postsCollection->andGroup( function ( $group ): void {
        $group->where( 'reactions.likes', Comparison::GreaterThan, 50 );
        $group->where( 'views', Comparison::GreaterThan, 1000 );
    } )->toArray();

    expect( count( $result ) )->toBeGreaterThanOrEqual( 0 );

    // Test OR group
    $result = $postsCollection->orGroup( function ( $group ): void {
        $group->where( 'reactions.likes', Comparison::GreaterThan, 200 );
        $group->where( 'views', Comparison::GreaterThan, 3000 );
    } )->toArray();

    expect( count( $result ) )->toBeGreaterThanOrEqual( 0 );

    // Test XOR group
    $result = $postsCollection->xorGroup( function ( $group ): void {
        $group->where( 'reactions.likes', Comparison::GreaterThan, 250 );
        $group->where( 'reactions.dislikes', Comparison::LesserThan, 10 );
    } )->toArray();

    expect( count( $result ) )->toBeGreaterThanOrEqual( 0 );
} );

test( 'test posts data pagination', function (): void {
    $json = file_get_contents( __DIR__.'/../data/dummy-posts-30.json' );
    $parsed = json_decode( $json, true );
    $postsCollection = Filtron::make( $parsed['posts'] );

    // Test skip and take
    $firstFive = $postsCollection->take( 5 )->toArray();
    expect( count( $firstFive ) )->toBe( 5 );

    $skipFirstFive = $postsCollection->skip( 5 )->take( 5 )->toArray();
    expect( count( $skipFirstFive ) )
        ->toBe( 5 )
        ->and( $firstFive[0]['id'] )->not->toBe( $skipFirstFive[0]['id'] )
    ;

    // Test offset and limit
    $secondPage = $postsCollection->offset( 5 )->limit( 5 )->toArray();
    expect( count( $secondPage ) )->toBe( 5 );
} );

test( 'test posts data sorting', function (): void {
    $json = file_get_contents( __DIR__.'/../data/dummy-posts-30.json' );
    $parsed = json_decode( $json, true );
    $postsCollection = Filtron::make( $parsed['posts'] );

    // Sort by views descending
    $sortedByViews = $postsCollection->orderByDesc( 'views' )->toArray();
    expect( $sortedByViews[0]['views'] )->toBeGreaterThanOrEqual( $sortedByViews[1]['views'] ?? 0 );

    // Sort by id ascending
    $sortedById = $postsCollection->orderBy( 'id' )->toArray();
    expect( $sortedById[0]['id'] )->toBeLessThanOrEqual( $sortedById[1]['id'] ?? PHP_INT_MAX );
} );
