<?php

declare(strict_types=1);

namespace Filtron\Tests\MockData\Realistic;

/**
 * Provides realistic test data based on the existing stories.json data.
 * 
 * This class creates mock data that reflects the structure and patterns found
 * in the real test data for more authentic integration testing.
 */
class TestDataFactory
{
    /**
     * Creates realistic pricing data based on story IDs from the test data.
     * 
     * @return array<string, float> Associative array mapping story IDs to prices
     */
    public static function createRealisticPricingData(): array
    {
        return [
            '445002665' => 29.99,  // Mars article
            '444996765' => 19.99,  // Earth article
            '445020772' => 0.00,   // Author - free
            '445021953' => 0.00,   // Author - free
            '444996626' => 0.00,   // Category - free
            '444996629' => 0.00,   // Category - free
            '444996710' => 0.00,   // Category - free
            'random-id-1' => 49.99,
            'random-id-2' => 15.50,
            'random-id-3' => 89.99,
        ];
    }

    /**
     * Creates realistic user profile data based on author UUIDs from the test data.
     * 
     * @return array<string, array<string, mixed>> Associative array mapping UUIDs to profile data
     */
    public static function createRealisticUserProfileData(): array
    {
        return [
            'e7307a9e-a3c5-47ad-8f6c-a1a36fe528e2' => [
                'id' => 'e7307a9e-a3c5-47ad-8f6c-a1a36fe528e2',
                'name' => 'Sarah Saturn',
                'bio' => 'Marketing guru and space enthusiast',
                'email' => 'sarah.saturn@example.com',
                'role' => 'author',
                'join_date' => '2023-01-15',
            ],
            '51eed33d-855f-415c-ac0d-4404e03b89e1' => [
                'id' => '51eed33d-855f-415c-ac0d-4404e03b89e1',
                'name' => 'Jimmy Moons',
                'bio' => 'Front-end engineer passionate about beautiful websites',
                'email' => 'jimmy.moons@example.com',
                'role' => 'engineer',
                'join_date' => '2023-03-22',
            ],
            'random-user-1' => [
                'id' => 'random-user-1',
                'name' => 'John Doe',
                'bio' => 'Regular user',
                'email' => 'john.doe@example.com',
                'role' => 'user',
                'join_date' => '2024-05-10',
            ],
            'random-user-2' => [
                'id' => 'random-user-2',
                'name' => 'Jane Smith',
                'bio' => 'Premium subscriber',
                'email' => 'jane.smith@example.com',
                'role' => 'premium',
                'join_date' => '2024-02-18',
            ],
        ];
    }

    /**
     * Creates realistic inventory data based on product/story IDs.
     * 
     * @return array<string, int> Associative array mapping product IDs to inventory counts
     */
    public static function createRealisticInventoryData(): array
    {
        return [
            '445002665' => 15,  // Mars article - limited stock
            '444996765' => 42,  // Earth article - popular item
            '445020772' => 100, // Author - unlimited supply
            '445021953' => 100, // Author - unlimited supply
            '444996626' => 200, // Category - unlimited supply
            '444996629' => 200, // Category - unlimited supply
            '444996710' => 200, // Category - unlimited supply
            'random-product-1' => 5,
            'random-product-2' => 0,   // Out of stock
            'random-product-3' => 250,
        ];
    }

    /**
     * Creates a realistic combined dataset with multiple loader types.
     * 
     * @return array<string, array<string, mixed>> Combined dataset with pricing, profiles, and inventory
     */
    public static function createCombinedRealisticTestData(): array
    {
        return [
            'pricing' => self::createRealisticPricingData(),
            'profiles' => self::createRealisticUserProfileData(),
            'inventory' => self::createRealisticInventoryData(),
        ];
    }
}