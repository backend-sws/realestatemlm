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

        $director1User = User::query()->updateOrCreate(
            ['email' => 'director1@realestatemlm.test'],
            [
                'name' => 'Director 1',
                'mobile' => '9000000101',
                'password' => 'Password@123',
                'role' => UserRole::Associate,
                'status' => 'ACTIVE',
                'email_verified_at' => now(),
            ]
        );

        $director1 = Associate::query()->updateOrCreate(
            ['user_id' => $director1User->id],
            [
                'associate_code' => 'DIR-1001',
                'referral_code' => 'DIR-1001',
                'sponsor_id' => null,
                'leadership_type' => Associate::LEADERSHIP_DIRECTOR_1,
                'kyc_status' => KycStatus::Verified,
                'contract_accepted_at' => now(),
                'status' => 'ACTIVE',
                'activated_at' => now(),
            ]
        );

        $director2User = User::query()->updateOrCreate(
            ['email' => 'director2@realestatemlm.test'],
            [
                'name' => 'Director 2',
                'mobile' => '9000000102',
                'password' => 'Password@123',
                'role' => UserRole::Associate,
                'status' => 'ACTIVE',
                'email_verified_at' => now(),
            ]
        );

        $director2 = Associate::query()->updateOrCreate(
            ['user_id' => $director2User->id],
            [
                'associate_code' => 'DIR-1002',
                'referral_code' => 'DIR-1002',
                'sponsor_id' => $director1->id,
                'leadership_type' => Associate::LEADERSHIP_DIRECTOR_2,
                'kyc_status' => KycStatus::Verified,
                'contract_accepted_at' => now(),
                'status' => 'ACTIVE',
                'activated_at' => now(),
            ]
        );

        $companyUser = User::query()->updateOrCreate(
            ['email' => 'company@realestatemlm.test'],
            [
                'name' => 'Company ID',
                'mobile' => '9000000103',
                'password' => 'Password@123',
                'role' => UserRole::Associate,
                'status' => 'ACTIVE',
                'email_verified_at' => now(),
            ]
        );

        $companyAssociate = Associate::query()->updateOrCreate(
            ['user_id' => $companyUser->id],
            [
                'associate_code' => 'COMP-1000',
                'referral_code' => 'COMP-1000',
                'sponsor_id' => $director2->id,
                'leadership_type' => Associate::LEADERSHIP_COMPANY_ID,
                'kyc_status' => KycStatus::Verified,
                'contract_accepted_at' => now(),
                'status' => 'ACTIVE',
                'activated_at' => now(),
            ]
        );

        $rootUser = User::query()->updateOrCreate(
            ['email' => 'associate@realestatemlm.test'],
            [
                'name' => 'Root Associate Leader',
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
                'referral_code' => 'SPON-ROOT',
                'sponsor_id' => $companyAssociate->id,
                'leadership_type' => null,
                'kyc_status' => KycStatus::Verified,
                'contract_accepted_at' => now(),
                'status' => 'ACTIVE',
                'activated_at' => now(),
            ]
        );

        Associate::query()
            ->whereNull('sponsor_id')
            ->whereNull('leadership_type')
            ->update(['sponsor_id' => $companyAssociate->id]);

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
