<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Subscription;

class SubscriptionSeeder extends Seeder
{
    public function run(): void
    {
        // Wipe all existing subscriptions
        Subscription::query()->delete();

        // Seed with provided plans
        Subscription::insert([
            [
                'id' => 1,
                'name' => 'Free Plan',
                'price' => 0.00,
                'storage_limit' => 0.5 * 1024 * 1024 * 1024, // 0.5 GB in bytes
                'operation_limit' => 1000,
                'description' => 'Perfect for trying out our AI vision capabilities',
                'features' => json_encode([
                    'Basic Image Analysis',
                    'Standard AI Models',
                    'Community Support',
                    'Basic Filtering',
                ]),
                'is_free' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'name' => 'Basic Plan',
                'price' => 19.99,
                'storage_limit' => 5.0 * 1024 * 1024 * 1024, // 5 GB in bytes
                'operation_limit' => 10000,
                'description' => 'Ideal for small teams and individual professionals',
                'features' => json_encode([
                    'Advanced Image Analysis',
                    'All AI Models',
                    'Priority Support',
                    'Smart Filtering',
                    'Batch Processing',
                    'Export Reports',
                ]),
                'is_free' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'name' => 'Pro Plan',
                'price' => 49.99,
                'storage_limit' => 25.0 * 1024 * 1024 * 1024, // 25 GB in bytes
                'operation_limit' => 100000,
                'description' => 'Perfect for growing businesses and teams',
                'features' => json_encode([
                    'Everything in Basic',
                    'Advanced Analytics Dashboard',
                    'API Access',
                    'Custom Workflows',
                    'Team Collaboration',
                    'White-label Reports',
                    'Priority Support',
                ]),
                'is_free' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'name' => 'Enterprise Plan',
                'price' => 99.99,
                'storage_limit' => 100.0 * 1024 * 1024 * 1024, // 100 GB in bytes
                'operation_limit' => 1000000,
                'description' => 'For large organizations with high-volume needs',
                'features' => json_encode([
                    'Everything in Pro',
                    'Unlimited Storage',
                    'Custom AI Model Training',
                    'Dedicated Account Manager',
                    'SLA Guarantee',
                    'On-premise Deployment',
                    'Advanced Security',
                    'Custom Integrations',
                ]),
                'is_free' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
