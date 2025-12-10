<?php

declare( strict_types=1 );

namespace Filtron\Tests\DataProviders;

use Filtron\Filtron;

trait LoadsJsonTestDataTrait {

    private static array $jsonDataCache = [];

    protected function getPostsData(): Filtron {
        if ( ! isset( self::$jsonDataCache['posts'] ) ) {

            $json = file_get_contents( \dirname( __DIR__ ).'/data/dummy-posts-30.json' );
            $decoded = json_decode( $json, true );
            self::$jsonDataCache['posts'] = Filtron::make( $decoded['posts'] );
        }

        return self::$jsonDataCache['posts'];
    }

    protected function getCommitsData( string $file ): Filtron {
        $key = "commits_{$file}";

        if ( ! isset( self::$jsonDataCache[$key] ) ) {
            $json = file_get_contents( \dirname( __DIR__ )."/data/{$file}" );
            self::$jsonDataCache[$key] = Filtron::make( json_decode( $json, true ) );
        }

        return self::$jsonDataCache[$key];
    }

    protected function getPackagesData(): Filtron {
        if ( ! isset( self::$jsonDataCache['packages'] ) ) {
            $json = file_get_contents( \dirname( __DIR__ ).'/data/dummy-composer.lock' );
            $decoded = json_decode( $json, true );
            self::$jsonDataCache['packages'] = Filtron::make( $decoded['packages'] ?? [] );
        }

        return self::$jsonDataCache['packages'];
    }

    protected function getStoriesData(): Filtron {
        if ( ! isset( self::$jsonDataCache['stories'] ) ) {
            $json = file_get_contents( \dirname( __DIR__ ).'/data/stories.json' );
            self::$jsonDataCache['stories'] = Filtron::fromJson( $json );
        }

        return self::$jsonDataCache['stories'];
    }

    protected function getStoryData(): Filtron {
        if ( ! isset( self::$jsonDataCache['story'] ) ) {
            $json = file_get_contents( \dirname( __DIR__ ).'/data/story.json' );
            self::$jsonDataCache['story'] = Filtron::fromJson( $json );
        }

        return self::$jsonDataCache['story'];
    }
}
