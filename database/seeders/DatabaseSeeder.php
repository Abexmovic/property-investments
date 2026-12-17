<?php

namespace Database\Seeders;

use App\Models\LedgerTransaction;
use App\Models\Property;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Demo Admin Account (local development & portfolio demo only)
        $admin = User::updateOrCreate(
            ['email' => 'admin@propertyinvestments.test'],
            [
                'name' => 'Platform Admin',
                'password' => Hash::make('AdminPass123!'),
                'role' => User::ROLE_ADMIN,
                'email_verified_at' => now(),
            ]
        );
        Wallet::firstOrCreate(['user_id' => $admin->id], ['balance' => 0]);

        // Demo Investor Account (local development & portfolio demo only)
        $user = User::updateOrCreate(
            ['email' => 'investor@propertyinvestments.test'],
            [
                'name' => 'Adaeze Investor',
                'password' => Hash::make('InvestorPass123!'),
                'role' => User::ROLE_USER,
                'email_verified_at' => now(),
            ]
        );

        $wallet = Wallet::firstOrCreate(['user_id' => $user->id], ['balance' => 250000]);

        if (! LedgerTransaction::where('reference', 'DEP-DEMO-SEED-001')->exists()) {
            $wallet->update(['balance' => 250000]);

            LedgerTransaction::create([
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'type' => LedgerTransaction::TYPE_DEPOSIT,
                'amount' => 250000,
                'balance_before' => 0,
                'balance_after' => 250000,
                'reference' => 'DEP-DEMO-SEED-001',
                'status' => LedgerTransaction::STATUS_COMPLETED,
                'description' => 'Initial seeded demo balance',
            ]);
        }

        // Four Sample Fractional Properties (all monetary amounts stored as integer Naira)
        $properties = [
            [
                'title' => 'Lekki Phase 1 Luxury Duplex Co-Ownership',
                'location' => 'Lekki Phase 1, Lagos',
                'description' => 'Modern 4-bedroom semi-detached residential duplex in a gated estate with strong short-let rental demand and steady capital appreciation.',
                'total_value' => 150000000,
                'price_per_unit' => 50000,
                'total_units' => 3000,
                'available_units' => 1850,
                'expected_annual_return' => 18.50,
                'status' => Property::STATUS_OPEN,
            ],
            [
                'title' => 'Victoria Island Commercial Suites',
                'location' => 'Victoria Island, Lagos',
                'description' => 'Grade-A serviced office floor leased to corporate tenants on multi-year contracts with quarterly rental yield distributions.',
                'total_value' => 300000000,
                'price_per_unit' => 100000,
                'total_units' => 3000,
                'available_units' => 920,
                'expected_annual_return' => 21.00,
                'status' => Property::STATUS_OPEN,
            ],
            [
                'title' => 'Maitama Smart Apartments',
                'location' => 'Maitama, Abuja',
                'description' => 'Solar-backed 2-bedroom executive apartments located minutes from diplomatic zones with high corporate occupancy.',
                'total_value' => 120000000,
                'price_per_unit' => 25000,
                'total_units' => 4800,
                'available_units' => 3200,
                'expected_annual_return' => 16.75,
                'status' => Property::STATUS_OPEN,
            ],
            [
                'title' => 'Ikeja GRA Student & Tech Lofts',
                'location' => 'Ikeja GRA, Lagos',
                'description' => 'Fully subscribed co-living studio building close to major commercial hubs, currently yielding annual rental returns.',
                'total_value' => 80000000,
                'price_per_unit' => 20000,
                'total_units' => 4000,
                'available_units' => 0,
                'expected_annual_return' => 17.25,
                'status' => Property::STATUS_FUNDED,
            ],
        ];

        foreach ($properties as $propertyData) {
            Property::updateOrCreate(
                ['title' => $propertyData['title']],
                $propertyData
            );
        }
    }
}
