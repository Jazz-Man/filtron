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

        $fieldConfig = new \Filtron\FieldConfig('test_field');
        $context = new \Filtron\Support\FieldDataLoaderContext('test_field', $fieldConfig);
        self::assertSame( 'value1', $loader->load( 'id1', $context ) );
        self::assertSame( 'value2', $loader->load( 'id2', $context ) );
        self::assertNull( $loader->load( 'nonexistent', $context ) );
    }

    public function testDelayedFieldDataLoader(): void {
        $dataMap = ['id1' => 'delayed_value1'];
        $loader = new DelayedFieldDataLoader( $dataMap );

        $fieldConfig = new \Filtron\FieldConfig('test_field');
        $context = new \Filtron\Support\FieldDataLoaderContext('test_field', $fieldConfig);
        $startTime = microtime( true );
        $result = $loader->load( 'id1', $context );
        $endTime = microtime( true );

        self::assertSame( 'delayed_value1', $result );
        self::assertGreaterThanOrEqual( 0.001, $endTime - $startTime ); // At least 1ms delay
    }

    public function testExceptionFieldDataLoader(): void {
        $loader = new ExceptionFieldDataLoader( 'Test exception message' );
        $fieldConfig = new \Filtron\FieldConfig('test_field');
        $context = new \Filtron\Support\FieldDataLoaderContext('test_field', $fieldConfig);

        $this->expectException( Exception::class );
        $this->expectExceptionMessage( 'Test exception message' );
        $loader->load( 'any_value', $context );
    }

    public function testClosureLoaders(): void {
        $dataMap = ['id1' => 'closure_value1', 'id2' => 'closure_value2'];
        $closureLoader = ClosureLoaders::createSimpleClosureLoader( $dataMap );
        $fieldConfig = new \Filtron\FieldConfig('test_field');
        $context = new \Filtron\Support\FieldDataLoaderContext('test_field', $fieldConfig);

        self::assertSame( 'closure_value1', $closureLoader( 'id1', $context ) );
        self::assertSame( 'closure_value2', $closureLoader( 'id2', $context ) );
        self::assertNull( $closureLoader( 'nonexistent', $context ) );
    }

    public function testPrefixedClosureLoader(): void {
        $prefixedLoader = ClosureLoaders::createPrefixedClosureLoader( 'test_' );
        $fieldConfig = new \Filtron\FieldConfig('test_field');
        $context = new \Filtron\Support\FieldDataLoaderContext('test_field', $fieldConfig);

        self::assertSame( 'test_value', $prefixedLoader( 'value', $context ) );
        self::assertSame( 'test_123', $prefixedLoader( 123, $context ) );
    }

    public function testExceptionClosureLoader(): void {
        $exceptionLoader = ClosureLoaders::createExceptionClosureLoader( 'Closure test exception' );
        $fieldConfig = new \Filtron\FieldConfig('test_field');
        $context = new \Filtron\Support\FieldDataLoaderContext('test_field', $fieldConfig);

        $this->expectException( Exception::class );
        $this->expectExceptionMessage( 'Closure test exception' );
        $exceptionLoader( 'any_value', $context );
    }
}
