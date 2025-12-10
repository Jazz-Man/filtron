<?php

declare( strict_types=1 );

use Filtron\Tests\DataProviders\LoadsJsonTestDataTrait;

uses( LoadsJsonTestDataTrait::class );

test( 'extractKey extracts stories from stories.json', function (): void {
    $collection = $this->getStoriesData();

    // Test that we can extract the 'stories' key from stories.json
    $stories = $collection->extractKey( 'stories' )->toArray();

    expect( $stories )
        ->toBeArray()
        ->and( count( $stories ) )
        ->toBe( 1 )
        ->and( $stories[0] )
        ->toBeArray()
        ->and( count( $stories[0] ) )
        ->toBeGreaterThan( 0 )
        ->and( $stories[0][0]['name'] ?? null )
        ->toBe( 'Mars Unveiled: Exploring the Mysteries and Marvels of the Red Frontier' )
    ;
    // Should contain one item which is the stories array
    // Stories array should not be empty
} );

test( 'extractKey extracts cv from stories.json', function (): void {
    $collection = $this->getStoriesData();

    // Test that we can extract the 'cv' key from stories.json
    $cv = $collection->extractKey( 'cv' )->toArray();

    expect( $cv )
        ->toBeArray()
        ->and( count( $cv ) )
        ->toBe( 1 )
        ->and( $cv[0] )
        ->toBe( 1711039689 )
    ;
    // Should contain one item which is the cv value
} );

test( 'extractKey extracts rels from stories.json', function (): void {
    $collection = $this->getStoriesData();

    // Test that we can extract the 'rels' key from stories.json
    $rels = $collection->extractKey( 'rels' )->toArray();

    expect( $rels )
        ->toBeArray()
        ->and( count( $rels ) )
        ->toBe( 1 )
        ->and( $rels[0] )
        ->toBeArray()
        ->and( count( $rels[0] ) )
        ->toBeGreaterThan( 0 )
        ->and( $rels[0][0]['name'] ?? null )
        ->toBe( 'Sarah Saturn' )
    ;
    // Should contain one item which is the rels array
    // Rels array should not be empty
} );

test( 'extractKey extracts story from story.json', function (): void {
    $collection = $this->getStoryData();

    // Test that we can extract the 'story' key from story.json
    $story = $collection->extractKey( 'story' )->toArray();

    expect( $story )
        ->toBeArray()
        ->and( count( $story ) )
        ->toBe( 1 )
        ->and( $story[0] )
        ->toBeArray()
        ->and( $story[0]['name'] ?? null )
        ->toBe( 'Home' )
        ->and( $story[0]['id'] ?? null )
        ->toBe( 507271391 )
    ;
    // Should contain one item which is the story object
} );

test( 'extractKey returns empty collection for non-existent key in stories.json', function (): void {
    $collection = $this->getStoriesData();

    // Test that extracting a non-existent key returns an empty collection
    $result = $collection->extractKey( 'nonexistent' )->toArray();

    expect( $result )
        ->toBeArray()
        ->and( count( $result ) )
        ->toBe( 0 )
    ;
} );

test( 'extractKey returns empty collection for non-existent key in story.json', function (): void {
    $collection = $this->getStoryData();

    // Test that extracting a non-existent key returns an empty collection
    $result = $collection->extractKey( 'nonexistent' )->toArray();

    expect( $result )
        ->toBeArray()
        ->and( count( $result ) )
        ->toBe( 0 )
    ;
} );

test( 'extractKey maintains chaining after extraction', function (): void {
    $collection = $this->getStoriesData();

    // Test that we can chain operations after extractKey
    $stories = $collection->extractKey( 'stories' )
        ->first() // Get the first (and only) element
    ;

    expect( $stories )
        ->toBeArray()
        ->and( count( $stories ) )
        ->toBeGreaterThan( 0 )
        ->and( $stories[0]['name'] ?? null )
        ->toBe( 'Mars Unveiled: Exploring the Mysteries and Marvels of the Red Frontier' )
    ;
} );

test( 'extractKey works with posts data', function (): void {
    $collection = $this->getPostsData();

    // Test that extractKey returns empty array when key doesn't exist in posts data
    $result = $collection->extractKey( 'stories' )->toArray();

    expect( $result )
        ->toBeArray()
        ->and( count( $result ) )
        ->toBe( 0 )
    ;
} );
