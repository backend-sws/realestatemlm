<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CommissionStatus;
use App\Enums\KycStatus;
use App\Enums\PayoutStatus;
use App\Enums\PlotStatus;
use App\Enums\QualificationPeriod;
use App\Enums\SelfTargetMode;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\BrokerageReceipt;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Models\DeductionRule;
use App\Models\LandingInquiry;
use App\Models\LandParcel;
use App\Models\Lead;
use App\Models\PayoutBatch;
use App\Models\PayoutLine;
use App\Models\Plot;
use App\Models\Project;
use App\Models\RankSlab;
use App\Models\SalePayment;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\SaleEligibilityService;
use Illuminate\Database\Seeder;

class DemoWorkspaceSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $financeAdmin = User::query()->where('email', 'finance@realestatemlm.test')->firstOrFail();
        $salesAdmin = User::query()->where('email', 'sales@realestatemlm.test')->firstOrFail();
        $rootAssoc = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();
        $demoCustomer = User::query()->where('email', 'customer@realestatemlm.test')->firstOrFail();

        // 1. Enable live policy & Rank Slabs v1 for demo showcase
        $settings = CompanySettings::query()->latest('policy_version')->firstOrFail();
        $settings->update([
            'qualification_period' => QualificationPeriod::Lifetime,
            'self_target_mode' => SelfTargetMode::RankUpgradeGate,
            'entry_rank_enabled' => true,
            'min_payout_threshold' => 500,
            'live_payout_enabled' => true,
            'approved_by' => $superAdmin->id,
            'approved_at' => $settings->approved_at ?? now(),
        ]);

        RankSlab::query()
            ->where('policy_version', $settings->policy_version)
            ->update(['is_draft' => false, 'enabled' => true]);

        // Set PAN/Bank + Demo clicks on Root Associate so payouts & referral tracking look rich
        $rootAssoc->update([
            'pan_encrypted' => $rootAssoc->pan_encrypted ?: 'ABCDE1001F',
            'bank_account_encrypted' => $rootAssoc->bank_account_encrypted ?: '300011223344',
            'ifsc_code' => $rootAssoc->ifsc_code ?: 'SBIN0001001',
            'bank_name' => $rootAssoc->bank_name ?: 'State Bank of India',
            'bank_verified_at' => $rootAssoc->bank_verified_at ?? now(),
            'referral_clicks' => max(24, (int) $rootAssoc->referral_clicks),
        ]);

        $demoCustomer->update([
            'referred_by_associate_id' => $demoCustomer->referred_by_associate_id ?? $rootAssoc->id,
        ]);

        // 2. Active TDS Rule
        DeductionRule::query()->updateOrCreate(
            ['code' => 'TDS-194H'],
            [
                'name' => 'Brokerage TDS Sec 194H',
                'rule_type' => 'TDS',
                'rate_percent' => 5.00,
                'min_threshold_amount' => 1000.00,
                'requires_pan' => true,
                'higher_rate_without_pan' => 20.00,
                'is_active' => true,
                'notes' => 'Demo statutory TDS rule',
                'updated_by' => $financeAdmin->id,
            ]
        );

        // 3. Multi-Level Associate Genealogy Tree under RE-1001
        $arjun = $this->upsertAssociate('Arjun Mehta', 'arjun.demo@realestatemlm.test', '9000000011', 'RE-1002', 'SPON-A102', $rootAssoc->id, 'XYZAB1002C', '400011223302', 9);
        $neha = $this->upsertAssociate('Neha Verma', 'neha.demo@realestatemlm.test', '9000000012', 'RE-1003', 'SPON-B103', $rootAssoc->id, 'LMNOP1003D', '400011223303', 4);
        $rohit = $this->upsertAssociate('Rohit Sharma', 'rohit.demo@realestatemlm.test', '9000000013', 'RE-1004', 'SPON-C104', $arjun->id, 'QRSTU1004E', '400011223304', 6);
        $pooja = $this->upsertAssociate('Pooja Singh', 'pooja.demo@realestatemlm.test', '9000000014', 'RE-1005', 'SPON-D105', $rohit->id, 'VWXYZ1005F', '400011223305', 3);

        // 4. Projects, Mother Land Parcel & Subdivided Child Plots
        $greenValley = Project::query()->updateOrCreate(
            ['project_code' => 'PRJ-GREEN'],
            [
                'name' => 'Green Valley Enclave',
                'promoter_name' => 'RealEstate Advisory Developers',
                'location' => 'Patna Ring Road Corridor',
                'rera_number' => 'BRERAP00101-1',
                'rera_status' => 'REGISTERED',
                'status' => 'ACTIVE',
                'is_featured_on_landing' => true,
            ]
        );

        $royalCorridor = Project::query()->updateOrCreate(
            ['project_code' => 'PRJ-ROYAL'],
            [
                'name' => 'Royal Heritage Township',
                'promoter_name' => 'RealEstate Advisory Developers',
                'location' => 'Bihta Tech Corridor',
                'rera_number' => 'BRERAP00202-2',
                'rera_status' => 'REGISTERED',
                'status' => 'ACTIVE',
                'is_featured_on_landing' => true,
            ]
        );

        $parcelA = LandParcel::query()->updateOrCreate(
            ['project_id' => $greenValley->id, 'parcel_code' => 'PARCEL-A'],
            [
                'name' => 'Block A Mother Parcel (10,000 sq.ft)',
                'survey_number' => 'KHATA-402 / KHESRA-118',
                'total_area' => 10000.00,
                'road_common_area' => 1600.00,
                'width_ft' => 100.00,
                'length_ft' => 100.00,
                'unit' => 'sq.ft',
                'default_rate_per_unit' => 1500.00,
                'facing_default' => 'East',
                'front_road_name' => '40ft Green Boulevard',
                'front_road_width_ft' => 40.00,
                'north_boundary' => 'Park & Clubhouse',
                'east_boundary' => '40ft Main Road',
                'south_boundary' => 'Sector B Plots',
                'west_boundary' => '30ft Internal Road',
                'notes' => 'Subdivided residential plotted layout',
                'created_by' => $superAdmin->id,
            ]
        );

        $plotA101 = $this->upsertPlot($greenValley, $parcelA, 'A-101', 'Block A', 1200, 30, 40, 'East', false, 30, 1800000, PlotStatus::SoldRegistered);
        $plotA102 = $this->upsertPlot($greenValley, $parcelA, 'A-102', 'Block A', 1400, 35, 40, 'East', true, 40, 2200000, PlotStatus::SoldRegistered);
        $plotA103 = $this->upsertPlot($greenValley, $parcelA, 'A-103', 'Block A', 1100, 27.5, 40, 'North', false, 30, 1650000, PlotStatus::PartiallyPaid);
        $this->upsertPlot($greenValley, $parcelA, 'A-104', 'Block A', 1250, 25, 50, 'East', false, 30, 1875000, PlotStatus::Available);
        $this->upsertPlot($greenValley, $parcelA, 'A-105', 'Block A', 1500, 30, 50, 'North-East', true, 40, 2325000, PlotStatus::Available);
        $this->upsertPlot($greenValley, $parcelA, 'A-106', 'Block A', 1200, 30, 40, 'West', false, 30, 1800000, PlotStatus::Available);

        $this->upsertPlot($royalCorridor, null, 'R-201', 'Sector 1', 1000, 25, 40, 'East', false, 30, 1450000, PlotStatus::Available);
        $this->upsertPlot($royalCorridor, null, 'R-202', 'Sector 1', 1500, 30, 50, 'North', true, 40, 2250000, PlotStatus::Available);
        $this->upsertPlot($royalCorridor, null, 'R-203', 'Sector 1', 1800, 36, 50, 'East', false, 30, 2610000, PlotStatus::Available);

        // 5. Demo Bookings + Auto-Generated Commissions across the Tree
        $eligibility = app(SaleEligibilityService::class);

        // Booking 1: A-102 sold by Arjun (RE-1002 -> upline Root RE-1001), paid & disbursed
        $bk102 = Booking::query()->where('booking_number', 'BK-DEMO-102')->first();
        if ($bk102 === null) {
            $leadPriya = Lead::query()->create([
                'name' => 'Priya Kapoor',
                'mobile' => '9876500102',
                'normalized_mobile' => '9876500102',
                'email' => 'priya.kapoor@example.com',
                'normalized_email' => 'priya.kapoor@example.com',
                'city' => 'Patna',
                'source' => 'ASSOCIATE_REFERRAL',
                'consent_given' => true,
                'first_touch_at' => now()->subDays(10),
                'interested_project_id' => $greenValley->id,
                'interested_plot_id' => $plotA102->id,
                'owner_associate_id' => $arjun->id,
                'status' => 'CONVERTED',
                'created_by' => $salesAdmin->id,
            ]);

            $bk102 = Booking::query()->create([
                'booking_number' => 'BK-DEMO-102',
                'customer_lead_id' => $leadPriya->id,
                'plot_id' => $plotA102->id,
                'active_plot_id' => $plotA102->id,
                'seller_associate_id' => $arjun->id,
                'agreed_price' => 2200000,
                'discount_amount' => 0,
                'token_amount' => 500000,
                'registry_status' => 'VERIFIED',
                'registry_verified_at' => now()->subDays(5),
                'registry_verified_by' => $superAdmin->id,
                'sale_verified_at' => now()->subDays(5),
                'sale_verified_by' => $salesAdmin->id,
                'status' => PlotStatus::SoldRegistered,
            ]);

            SalePayment::query()->create([
                'booking_id' => $bk102->id,
                'installment_no' => 1,
                'due_amount' => 2200000,
                'paid_amount' => 2200000,
                'payment_mode' => 'RTGS',
                'bank_reference' => 'UTR-DEMO-2200',
                'receipt_number' => 'RCPT-DEMO-102',
                'paid_at' => now()->subDays(6),
                'verified_by' => $financeAdmin->id,
            ]);

            BrokerageReceipt::query()->create([
                'booking_id' => $bk102->id,
                'invoice_number' => 'INV-BRK-DEMO-102',
                'gross_brokerage' => 51920,
                'gst_tax_component' => 7920,
                'external_broker_share' => 0,
                'commissionable_brokerage' => 44000,
                'cleared_amount' => 44000,
                'cleared_date' => now()->subDays(4)->toDateString(),
                'confirmed_by' => $financeAdmin->id,
                'notes' => 'Demo cleared company brokerage',
            ]);

            // Auto-generates Volume & Commission rows across Arjun + Root
            $eligibility->evaluate($bk102);

            // Mark those entries Approved
            CommissionLedger::query()
                ->where('booking_id', $bk102->id)
                ->update([
                    'status' => CommissionStatus::Approved->value,
                    'approved_by' => $financeAdmin->id,
                    'approved_at' => now()->subDays(3),
                    'decision_reason' => 'Demo approved payout batch',
                ]);
        }

        $batch = PayoutBatch::query()->firstOrCreate(
            ['batch_code' => 'PAY-DEMO-01'],
            [
                'period_start' => now()->startOfMonth()->toDateString(),
                'period_end' => now()->toDateString(),
                'status' => PayoutStatus::Paid,
                'total_gross_amount' => 2200.00,
                'total_deductions' => 110.00,
                'total_payable' => 2090.00,
                'notes' => 'Demo monthly payout batch settled',
                'created_by' => $financeAdmin->id,
                'authorized_by' => $superAdmin->id,
                'authorized_at' => now()->subDays(2),
            ]
        );

        $arjunComm = CommissionLedger::query()->where('booking_id', $bk102->id)->where('associate_id', $arjun->id)->first();
        if ($arjunComm !== null) {
            $gross = (float) $arjunComm->amount;
            $tds = round($gross * 0.05, 2);
            $net = round($gross - $tds, 2);

            PayoutLine::query()->firstOrCreate(
                ['payout_batch_id' => $batch->id, 'associate_id' => $arjun->id],
                [
                    'direct_income' => $gross,
                    'team_income' => 0,
                    'back_forward' => 0,
                    'total_income' => $gross,
                    'tds_amount' => $tds,
                    'processing_charge' => 0,
                    'loan_deduction' => 0,
                    'payable_amount' => $net,
                    'carry_forward' => 0,
                    'paid_status' => 'PAID',
                    'paid_at' => now()->subDay(),
                    'payment_mode' => 'NEFT',
                    'bank_reference' => 'NEFT-DEMO-7788',
                ]
            );

            $arjunComm->update([
                'payout_batch_id' => $batch->id,
                'status' => CommissionStatus::Paid,
            ]);
            $batch->update([
                'total_gross_amount' => $gross,
                'total_deductions' => $tds,
                'total_payable' => $net,
            ]);
        }

        // Booking 2: A-101 bought by Demo Customer (customer@realestatemlm.test) via Pooja (RE-1005 -> Rohit -> Arjun -> Root)
        if (! Booking::query()->where('booking_number', 'BK-DEMO-101')->exists()) {
            $leadCust1 = Lead::query()->create([
                'name' => $demoCustomer->name,
                'mobile' => $demoCustomer->mobile,
                'normalized_mobile' => $demoCustomer->mobile,
                'email' => $demoCustomer->email,
                'normalized_email' => $demoCustomer->email,
                'city' => 'Patna',
                'source' => 'ASSOCIATE_REFERRAL',
                'consent_given' => true,
                'first_touch_at' => now()->subDays(3),
                'interested_project_id' => $greenValley->id,
                'interested_plot_id' => $plotA101->id,
                'owner_associate_id' => $pooja->id,
                'status' => 'CONVERTED',
                'created_by' => $salesAdmin->id,
            ]);

            $bk101 = Booking::query()->create([
                'booking_number' => 'BK-DEMO-101',
                'customer_lead_id' => $leadCust1->id,
                'plot_id' => $plotA101->id,
                'active_plot_id' => $plotA101->id,
                'seller_associate_id' => $pooja->id,
                'agreed_price' => 1800000,
                'discount_amount' => 50000,
                'discount_approved_by' => $superAdmin->id,
                'token_amount' => 350000,
                'registry_status' => 'VERIFIED',
                'registry_verified_at' => now()->subDay(),
                'registry_verified_by' => $superAdmin->id,
                'sale_verified_at' => now()->subDay(),
                'sale_verified_by' => $salesAdmin->id,
                'status' => PlotStatus::SoldRegistered,
            ]);

            SalePayment::query()->create([
                'booking_id' => $bk101->id,
                'installment_no' => 1,
                'due_amount' => 350000,
                'paid_amount' => 350000,
                'payment_mode' => 'UPI',
                'bank_reference' => 'UPI-DEMO-350',
                'receipt_number' => 'RCPT-DEMO-101A',
                'paid_at' => now()->subDays(3),
                'verified_by' => $salesAdmin->id,
            ]);

            SalePayment::query()->create([
                'booking_id' => $bk101->id,
                'installment_no' => 2,
                'due_amount' => 1400000,
                'paid_amount' => 1400000,
                'payment_mode' => 'RTGS',
                'bank_reference' => 'RTGS-DEMO-1400',
                'receipt_number' => 'RCPT-DEMO-101B',
                'paid_at' => now()->subDay(),
                'verified_by' => $financeAdmin->id,
            ]);

            BrokerageReceipt::query()->create([
                'booking_id' => $bk101->id,
                'invoice_number' => 'INV-BRK-DEMO-101',
                'gross_brokerage' => 47200,
                'gst_tax_component' => 7200,
                'external_broker_share' => 0,
                'commissionable_brokerage' => 40000,
                'cleared_amount' => 40000,
                'cleared_date' => now()->toDateString(),
                'confirmed_by' => $financeAdmin->id,
                'notes' => 'Auto-commission test brokerage on Customer A-101 sale',
            ]);

            // Auto-generates Pooja Direct + Upline Differential Commissions cleanly!
            $eligibility->evaluate($bk101);
        }

        // Booking 3: A-103 Partial Installment Booking for Demo Customer (shows active balance in Customer Portal)
        if (! Booking::query()->where('booking_number', 'BK-DEMO-103')->exists()) {
            $leadCust2 = Lead::query()->create([
                'name' => $demoCustomer->name,
                'mobile' => $demoCustomer->mobile,
                'normalized_mobile' => $demoCustomer->mobile,
                'email' => $demoCustomer->email,
                'normalized_email' => $demoCustomer->email,
                'city' => 'Patna',
                'source' => 'ASSOCIATE_REFERRAL',
                'consent_given' => true,
                'first_touch_at' => now()->subDay(),
                'interested_project_id' => $greenValley->id,
                'interested_plot_id' => $plotA103->id,
                'owner_associate_id' => $rootAssoc->id,
                'status' => 'CONVERTED',
                'created_by' => $salesAdmin->id,
            ]);

            $bk103 = Booking::query()->create([
                'booking_number' => 'BK-DEMO-103',
                'customer_lead_id' => $leadCust2->id,
                'plot_id' => $plotA103->id,
                'active_plot_id' => $plotA103->id,
                'seller_associate_id' => $rootAssoc->id,
                'agreed_price' => 1650000,
                'discount_amount' => 0,
                'token_amount' => 400000,
                'registry_status' => 'PENDING',
                'status' => PlotStatus::PartiallyPaid,
            ]);

            SalePayment::query()->create([
                'booking_id' => $bk103->id,
                'installment_no' => 1,
                'due_amount' => 400000,
                'paid_amount' => 400000,
                'payment_mode' => 'BANK_TRANSFER',
                'bank_reference' => 'IMPS-DEMO-400',
                'receipt_number' => 'RCPT-DEMO-103A',
                'paid_at' => now(),
                'verified_by' => $salesAdmin->id,
            ]);
        }

        // 6. Demo Referred Inquiry, Announcements & Support Ticket
        LandingInquiry::query()->firstOrCreate(
            ['normalized_mobile' => '9811199900'],
            [
                'full_name' => 'Karan Malhotra',
                'mobile' => '9811199900',
                'preferred_area' => 'Patna Ring Road Corridor',
                'plot_dimension' => 'A-104 • 1250 sq.ft',
                'inquiry_type' => 'site_visit',
                'status' => 'NEW',
                'referred_by_associate_id' => $rootAssoc->id,
                'notes' => 'Visited via Root Associate referral link',
            ]
        );

        Announcement::query()->firstOrCreate(
            ['title' => 'Green Valley Phase II Open for Site Visits'],
            [
                'body' => 'All East & Corner plots in Block A and Sector 1 are open for weekend guided tours. Ensure KYC verification before payout cycle closing.',
                'category' => 'POLICY',
                'is_pinned' => true,
                'is_active' => true,
                'published_at' => now(),
                'created_by' => $superAdmin->id,
            ]
        );

        SupportTicket::query()->firstOrCreate(
            ['ticket_number' => 'TKT-DEMO-01'],
            [
                'associate_id' => $rootAssoc->id,
                'category' => 'PAYOUT',
                'subject' => 'Site Visit Brochure & TDS Form Inquiry',
                'message' => 'Please share latest Green Valley Phase II brochure PDF for customer follow-ups.',
                'status' => 'OPEN',
            ]
        );
    }

    private function upsertAssociate(
        string $name,
        string $email,
        string $mobile,
        string $assocCode,
        string $refCode,
        int $sponsorId,
        string $pan,
        string $bankAcc,
        int $clicks,
    ): Associate {
        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'mobile' => $mobile,
                'password' => 'Password@123',
                'role' => UserRole::Associate,
                'status' => 'ACTIVE',
                'email_verified_at' => now(),
            ]
        );

        return Associate::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'associate_code' => $assocCode,
                'referral_code' => $refCode,
                'referral_clicks' => $clicks,
                'sponsor_id' => $sponsorId,
                'kyc_status' => KycStatus::Verified,
                'pan_encrypted' => $pan,
                'bank_account_encrypted' => $bankAcc,
                'ifsc_code' => 'SBIN0001234',
                'bank_name' => 'State Bank of India',
                'bank_verified_at' => now(),
                'contract_accepted_at' => now(),
                'status' => 'ACTIVE',
                'activated_at' => now(),
            ]
        );
    }

    private function upsertPlot(
        Project $project,
        ?LandParcel $parcel,
        string $plotNo,
        string $block,
        float $area,
        float $widthFt,
        float $lengthFt,
        string $facing,
        bool $isCorner,
        float $frontRoadFt,
        float $basePrice,
        PlotStatus $status,
    ): Plot {
        return Plot::query()->updateOrCreate(
            ['project_id' => $project->id, 'plot_number' => $plotNo],
            [
                'land_parcel_id' => $parcel?->id,
                'block_sector' => $block,
                'area' => $area,
                'unit' => 'sq.ft',
                'width_ft' => $widthFt,
                'length_ft' => $lengthFt,
                'facing' => $facing,
                'is_corner' => $isCorner,
                'front_road_width_ft' => $frontRoadFt,
                'base_price' => $basePrice,
                'premium_discount' => 0,
                'status' => $status,
                'is_subdivided_parent' => false,
            ]
        );
    }
}
