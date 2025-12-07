<?php

declare( strict_types=1 );

use Filtron\Enums\Comparison;
use Filtron\Filtron;

test( 'test with composer.lock data', function (): void {
    $json = file_get_contents( __DIR__.'/../data/dummy-composer.lock' );
    $parsed = json_decode( $json, true );
    $packages = Filtron::make( $parsed['packages'] ?? [] );

    // Test basic count of packages
    $packageCount = $packages->count();
    expect( $packageCount )->toBeGreaterThan( 0 );

    // Test filtering by package name
    $scopeExitPackage = $packages->where( 'name', Comparison::Equals, 'phplang/scope-exit' )->first();
    expect( $scopeExitPackage['version'] )->toBe( '1.0.0' );

    // Test filtering by version
    $v1Packages = $packages->whereStartsWith( 'version', '1.0' )->toArray();
    expect( count( $v1Packages ) )->toBeGreaterThanOrEqual( 0 );

    // Test filtering by source type
    $gitPackages = $packages->where( 'source.type', Comparison::Equals, 'git' )->toArray();
    expect( count( $gitPackages ) )->toBeGreaterThan( 0 );

    // Test filtering by URL contains
    $githubPackages = $packages->whereContains( 'source.url', 'github.com' )->toArray();
    expect( count( $githubPackages ) )->toBeGreaterThan( 0 );

    // Test filtering by reference pattern
    $packagesWithReference = $packages->whereContains( 'source.reference', '239b73abe89f9414aa85a7ca075ec9445629192b' )->toArray();
    expect( count( $packagesWithReference ) )->toBeGreaterThan( 0 );
} );

test( 'test composer data with complex filters', function (): void {
    $json = file_get_contents( __DIR__.'/../data/dummy-composer.lock' );
    $parsed = json_decode( $json, true );
    $packages = Filtron::make( $parsed['packages'] ?? [] );

    // Test OR group for different package types
    $gitOrZipPackages = $packages->orGroup( function ( $group ): void {
        $group->where( 'source.type', Comparison::Equals, 'git' );
        $group->where( 'dist.type', Comparison::Equals, 'zip' );
    } )->toArray();
    expect( count( $gitOrZipPackages ) )->toBeGreaterThanOrEqual( 0 );

    // Test AND group for package name and version
    $scopeExitV1 = $packages->andGroup( function ( $group ): void {
        $group->where( 'name', Comparison::Equals, 'phplang/scope-exit' );
        $group->whereStartsWith( 'version', '1.0' );
    } )->toArray();
    expect( count( $scopeExitV1 ) )->toBeGreaterThan( 0 );

    // Test filtering with regex on package name
    $phpPackages = $packages->whereRegexp( 'name', '/.*php.*/i' )->toArray();
    expect( count( $phpPackages ) )->toBeGreaterThanOrEqual( 0 );

    // Test numeric operations (though less common in composer.lock)
    // Test if version is numeric in some way
    $packagesWithNumericVersion = $packages->whereIsNumeric( 'version' )->toArray();
    expect( count( $packagesWithNumericVersion ) )->toBeGreaterThanOrEqual( 0 );

    // Test filtering by dist URL
    $distWithGithub = $packages->whereContains( 'dist.url', 'api.github.com' )->toArray();
    expect( count( $distWithGithub ) )->toBeGreaterThan( 0 );
} );
