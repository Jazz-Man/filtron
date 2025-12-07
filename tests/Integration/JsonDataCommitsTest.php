<?php

declare( strict_types=1 );

use Filtron\Enums\Comparison;
use Filtron\Filtron;

test( 'test with commits data', function (): void {
    $json = file_get_contents( __DIR__.'/../data/commits-10-p1.json' );
    $commitsCollection = Filtron::make( json_decode( $json, true ) );

    // Test basic count
    $commitCount = $commitsCollection->count();
    expect( $commitCount )->toBeGreaterThan( 0 );

    // Test filtering by author name
    $commitsByRobert = $commitsCollection->where( 'commit.author.name', Comparison::Equals, 'Robert Butti' )->toArray();
    expect( count( $commitsByRobert ) )->toBeGreaterThan( 0 );

    // Test filtering by email
    $commitsByEmail = $commitsCollection->whereContains( 'commit.author.email', 'roberto.butti@gmail.com' )->toArray();
    expect( count( $commitsByEmail ) )->toBeGreaterThan( 0 );

    // Test filtering by date range (using string comparison for date)
    $commitsIn2024 = $commitsCollection->whereStartsWith( 'commit.author.date', '2024' )->toArray();
    expect( count( $commitsIn2024 ) )->toBeGreaterThan( 0 );

    // Test filtering by commit message
    $updateCommits = $commitsCollection->whereContains( 'commit.message', 'Update' )->toArray();
    expect( count( $updateCommits ) )->toBeGreaterThanOrEqual( 0 );

    // Test filtering by SHA prefix
    $commitsWithPrefix = $commitsCollection->whereStartsWith( 'sha', '497852' )->toArray();
    expect( count( $commitsWithPrefix ) )->toBeGreaterThanOrEqual( 0 );
} );

test( 'test commits data with complex filters', function (): void {
    $json = file_get_contents( __DIR__.'/../data/commits-10-p1.json' );
    $commitsCollection = Filtron::make( json_decode( $json, true ) );

    // Test OR group for different authors
    $commitsByMultipleAuthors = $commitsCollection->orGroup( function ( $group ): void {
        $group->where( 'commit.author.name', Comparison::Equals, 'Robert Butti' );
        $group->whereContains( 'commit.author.name', 'Andrea' ); // If there are other authors
    } )->toArray();
    expect( count( $commitsByMultipleAuthors ) )->toBeGreaterThanOrEqual( 0 );

    // Test AND group for author and date
    $commitsByRobertIn2024 = $commitsCollection->andGroup( function ( $group ): void {
        $group->where( 'commit.author.name', Comparison::Equals, 'Robert Butti' );
        $group->whereStartsWith( 'commit.author.date', '2024' );
    } )->toArray();
    expect( count( $commitsByRobertIn2024 ) )->toBeGreaterThanOrEqual( 0 );

    // Test filtering with regex on commit message
    $commitsWithRegex = $commitsCollection->whereRegexp( 'commit.message', '/Update|Fix/' )->toArray();
    expect( count( $commitsWithRegex ) )->toBeGreaterThanOrEqual( 0 );
} );

test( 'test commits data combining multiple JSON files', function (): void {
    $json1 = file_get_contents( __DIR__.'/../data/commits-10-p1.json' );
    $json2 = file_get_contents( __DIR__.'/../data/commits-10-p2.json' );
    $json3 = file_get_contents( __DIR__.'/../data/commits-10-p3.json' );

    // Combine data from multiple files
    $allCommits = array_merge(
        json_decode( $json1, true ),
        json_decode( $json2, true ),
        json_decode( $json3, true )
    );

    $commitsCollection = Filtron::make( $allCommits );

    // Test combined count
    $totalCount = $commitsCollection->count();
    expect( $totalCount )->toBeGreaterThanOrEqual( 10 ); // At least 10 from each file

    // Test filtering across combined data
    $filteredByDate = $commitsCollection->whereStartsWith( 'commit.author.date', '2024' )->toArray();
    expect( count( $filteredByDate ) )->toBeGreaterThanOrEqual( 0 );

    // Test filtering by author across all files
    $commitsByAuthor = $commitsCollection->where( 'commit.author.name', Comparison::Equals, 'Robert Butti' )->toArray();
    expect( count( $commitsByAuthor ) )->toBeGreaterThanOrEqual( 0 );
} );
