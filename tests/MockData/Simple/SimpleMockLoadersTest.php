<?php

declare( strict_types=1 );

namespace Filtron\Tests\MockData\Simple;

use Exception;
use PHPUnit\Framework\TestCase;

/**
 * Test to verify that simple mock loaders are properly created and functional.
 *
 * @internal
 *
 * @coversNothing
 */
final class SimpleMockLoadersTest extends TestCase {

    public function testSimpleFieldDataLoader(): void {
        $dataMap = ['id1' => 'value1', 'id2' => 'value2'];
        $loader = new SimpleFieldDataLoader( $dataMap );

        self::assertSame( 'value1', $loader->load( 'id1', null ) );
        self::assertSame( 'value2', $loader->load( 'id2', null ) );
        self::assertNull( $loader->load( 'nonexistent', null ) );
    }

    public function testDelayedFieldDataLoader(): void {
        $dataMap = ['id1' => 'delayed_value1'];
        $loader = new DelayedFieldDataLoader( $dataMap );

        $startTime = microtime( true );
        $result = $loader->load( 'id1', null );
        $endTime = microtime( true );

        self::assertSame( 'delayed_value1', $result );
        self::assertGreaterThanOrEqual( 0.001, $endTime - $startTime ); // At least 1ms delay
    }

    public function testExceptionFieldDataLoader(): void {
        $loader = new ExceptionFieldDataLoader( 'Test exception message' );

        $this->expectException( Exception::class );
        $this->expectExceptionMessage( 'Test exception message' );
        $loader->load( 'any_value', null );
    }

    public function testClosureLoaders(): void {
        $dataMap = ['id1' => 'closure_value1', 'id2' => 'closure_value2'];
        $closureLoader = ClosureLoaders::createSimpleClosureLoader( $dataMap );

        self::assertSame( 'closure_value1', $closureLoader( 'id1', null ) );
        self::assertSame( 'closure_value2', $closureLoader( 'id2', null ) );
        self::assertNull( $closureLoader( 'nonexistent', null ) );
    }

    public function testPrefixedClosureLoader(): void {
        $prefixedLoader = ClosureLoaders::createPrefixedClosureLoader( 'test_' );

        self::assertSame( 'test_value', $prefixedLoader( 'value', null ) );
        self::assertSame( 'test_123', $prefixedLoader( 123, null ) );
    }

    public function testExceptionClosureLoader(): void {
        $exceptionLoader = ClosureLoaders::createExceptionClosureLoader( 'Closure test exception' );

        $this->expectException( Exception::class );
        $this->expectExceptionMessage( 'Closure test exception' );
        $exceptionLoader( 'any_value', null );
    }
}
