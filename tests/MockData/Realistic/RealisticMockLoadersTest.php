<?php

declare( strict_types=1 );

namespace Filtron\Tests\MockData\Realistic;

use PHPUnit\Framework\TestCase;

/**
 * Test to verify that realistic mock loaders are properly created and functional.
 *
 * @internal
 *
 * @coversNothing
 */
final class RealisticMockLoadersTest extends TestCase {

    public function testPricingApiLoader(): void {
        $priceMap = ['prod1' => 19.99, 'prod2' => 29.99];
        $loader = new PricingApiLoader( $priceMap, 0.001 ); // 1ms delay for testing
        $fieldConfig = new \Filtron\FieldConfig('test_field');
        $context = new \Filtron\Support\FieldDataLoaderContext('test_field', $fieldConfig);

        self::assertSame( 19.99, $loader->load( 'prod1', $context ) );
        self::assertSame( 29.99, $loader->load( 'prod2', $context ) );
        self::assertNull( $loader->load( 'nonexistent', $context ) );
    }

    public function testUserProfileDatabaseLoader(): void {
        $profileMap = [
            'user1' => ['name' => 'John Doe', 'email' => 'john@example.com'],
            'user2' => ['name' => 'Jane Smith', 'email' => 'jane@example.com'],
        ];
        $loader = new UserProfileDatabaseLoader( $profileMap, 0.001 ); // 1ms delay for testing
        $fieldConfig = new \Filtron\FieldConfig('test_field');
        $context = new \Filtron\Support\FieldDataLoaderContext('test_field', $fieldConfig);

        $expected1 = ['name' => 'John Doe', 'email' => 'john@example.com'];
        $expected2 = ['name' => 'Jane Smith', 'email' => 'jane@example.com'];

        self::assertSame( $expected1, $loader->load( 'user1', $context ) );
        self::assertSame( $expected2, $loader->load( 'user2', $context ) );
        self::assertNull( $loader->load( 'nonexistent', $context ) );
    }

    public function testInventoryCacheLoader(): void {
        $inventoryMap = ['item1' => 10, 'item2' => 25, 'item3' => 0];
        $loader = new InventoryCacheLoader( $inventoryMap, 0.001 ); // 1ms delay for testing
        $fieldConfig = new \Filtron\FieldConfig('test_field');
        $context = new \Filtron\Support\FieldDataLoaderContext('test_field', $fieldConfig);

        self::assertSame( 10, $loader->load( 'item1', $context ) );
        self::assertSame( 25, $loader->load( 'item2', $context ) );
        self::assertSame( 0, $loader->load( 'item3', $context ) );
        self::assertNull( $loader->load( 'nonexistent', $context ) );
    }

    public function testRealisticBatchLoading(): void {
        $priceMap = ['prod1' => 19.99, 'prod2' => 29.99, 'prod3' => 9.99];
        $loader = new PricingApiLoader( $priceMap, 0.001 ); // 1ms delay for testing
        $fieldConfig = new \Filtron\FieldConfig('test_field');
        $context = new \Filtron\Support\FieldDataLoaderContext('test_field', $fieldConfig);

        $results = $loader->loadBatch( ['prod1', 'prod2', 'nonexistent', 'prod3'], $context );

        self::assertSame( [19.99, 29.99, null, 9.99], $results );
    }

    public function testTestDataFactory(): void {
        $testData = TestDataFactory::createCombinedRealisticTestData();

        self::assertArrayHasKey( 'pricing', $testData );
        self::assertArrayHasKey( 'profiles', $testData );
        self::assertArrayHasKey( 'inventory', $testData );

        self::assertIsArray( $testData['pricing'] );
        self::assertIsArray( $testData['profiles'] );
        self::assertIsArray( $testData['inventory'] );

        // Check that pricing data contains expected keys
        self::assertArrayHasKey( '445002665', $testData['pricing'] );
        self::assertArrayHasKey( '444996765', $testData['pricing'] );

        // Check that profiles data contains expected keys
        self::assertArrayHasKey( 'e7307a9e-a3c5-47ad-8f6c-a1a36fe528e2', $testData['profiles'] );
        self::assertArrayHasKey( '51eed33d-855f-415c-ac0d-4404e03b89e1', $testData['profiles'] );

        // Check that inventory data contains expected keys
        self::assertArrayHasKey( '445002665', $testData['inventory'] );
        self::assertArrayHasKey( '444996765', $testData['inventory'] );
    }
}
