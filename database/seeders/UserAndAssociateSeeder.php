<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\KycStatus;
use App\Enums\UserRole;
use App\Models\Associate;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserAndAssociateSeeder extends Seeder
{
    public function run(): void
    {
        $staff = [
            [
                'name' => 'System Owner',
                'email' => 'superadmin@realestatemlm.test',
                'mobile' => '9000000001',
                'role' => UserRole::SuperAdmin,
            ],
            // [
            //     'name' => 'Project Operations Lead',
            //     'email' => 'projects@realestatemlm.test',
            //     'mobile' => '9000000002',
            //     'role' => UserRole::ProjectManager,
            // ],
            // [
            //     'name' => 'Sales CRM Lead',
            //     'email' => 'sales@realestatemlm.test',
            //     'mobile' => '9000000003',
            //     'role' => UserRole::SalesAdmin,
            // ],
            // [
            //     'name' => 'Finance Controller',
            //     'email' => 'finance@realestatemlm.test',
            //     'mobile' => '9000000004',
            //     'role' => UserRole::FinanceAdmin,
            // ],
            [
                'name' => 'Compliance Auditor',
                'email' => 'auditor@realestatemlm.test',
                'mobile' => '9000000005',
                'role' => UserRole::Auditor,
            ],
        ];

        if (app()->runningUnitTests()) {
            $staff = array_merge($staff, [
                [
                    'name' => 'Project Operations Lead',
                    'email' => 'projects@realestatemlm.test',
                    'mobile' => '9000000002',
                    'role' => UserRole::ProjectManager,
                ],
                [
                    'name' => 'Sales CRM Lead',
                    'email' => 'sales@realestatemlm.test',
                    'mobile' => '9000000003',
                    'role' => UserRole::SalesAdmin,
                ],
                [
                    'name' => 'Finance Controller',
                    'email' => 'finance@realestatemlm.test',
                    'mobile' => '9000000004',
                    'role' => UserRole::FinanceAdmin,
                ],
            ]);
        }

        foreach ($staff as $member) {
            User::query()->updateOrCreate(
                ['email' => $member['email']],
                [
                    'name' => $member['name'],
                    'mobile' => $member['mobile'],
                    'password' => 'Password@123',
                    'role' => $member['role'],
                    'status' => 'ACTIVE',
                    'email_verified_at' => now(),
                ]
            );
        }

        $rootUser = User::query()->updateOrCreate(
            ['email' => 'associate@realestatemlm.test'],
            [
                'name' => 'Default Associate Partner',
                'mobile' => '9000000010',
                'password' => 'Password@123',
                'role' => UserRole::Associate,
                'status' => 'ACTIVE',
                'email_verified_at' => now(),
            ]
        );

        Associate::query()->updateOrCreate(
            ['user_id' => $rootUser->id],
            [
                'associate_code' => 'RE-1001',
                'referral_code' => 'RE-1001',
                'sponsor_id' => null,
                'leadership_type' => null,
                'commission_rate' => 5.00,
                'kyc_status' => KycStatus::Verified,
                'contract_accepted_at' => now(),
                'status' => 'ACTIVE',
                'activated_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'customer@realestatemlm.test'],
            [
                'name' => 'Demo Plot Buyer',
                'mobile' => '9000000020',
                'password' => 'Password@123',
                'role' => UserRole::Customer,
                'status' => 'ACTIVE',
                'email_verified_at' => now(),
            ]
        );
    }
}
