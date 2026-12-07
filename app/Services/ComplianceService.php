<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\KycStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Associate;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BrokerageReceipt;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Models\ComplianceChecklist;
use App\Models\PayoutBatch;
use App\Models\Plot;
use App\Models\Project;
use App\Models\RankSlab;
use App\Models\RewardClaim;
use App\Models\User;
use App\Support\ServiceResult;
use Illuminate\Support\Facades\File;

class ComplianceService extends BaseService
{
    public const CATEGORY_SECTION_14 = 'OWNER_SECTION_14';

    public const CATEGORY_CA_FINANCE = 'CA_FINANCE';

    public const CATEGORY_RERA_LEGAL = 'RERA_LEGAL';

    public const CATEGORY_SECURITY_OPS = 'SECURITY_OPS';

    /**
     * Ensure all Section 14 Owner Sign-Off, CA, RERA & Security readiness items exist idempotently.
     */
    public function ensureDefaultItems(): void
    {
        $definitions = [
            // Section 14 (1..12)
            [
                'category' => self::CATEGORY_SECTION_14,
                'item_key' => 'sec14_1_qualification_period',
                'item_number' => 1,
                'title' => 'Qualification Period Mode',
                'default_state' => 'NEEDS_CONFIGURATION',
                'required_decision' => 'Lifetime / Financial Year / Calendar Year / Rolling 12 Months',
            ],
            [
                'category' => self::CATEGORY_SECTION_14,
                'item_key' => 'sec14_2_group_business_definition',
                'item_number' => 2,
                'title' => 'Group Business Definition',
                'default_state' => 'Descendants only (excl. self)',
                'required_decision' => 'Confirm exclusion of own personal sales from Group Business total',
            ],
            [
                'category' => self::CATEGORY_SECTION_14,
                'item_key' => 'sec14_3_self_business_target_mode',
                'item_number' => 3,
                'title' => 'Self Business Target Mode',
                'default_state' => 'NEEDS_CONFIGURATION',
                'required_decision' => 'Rank-upgrade gate / Reward-only gate / Both',
            ],
            [
                'category' => self::CATEGORY_SECTION_14,
                'item_key' => 'sec14_4_entry_5_percent_rule',
                'item_number' => 4,
                'title' => 'Entry 5% Direct Rule',
                'default_state' => 'Disabled until approved',
                'required_decision' => 'Confirm active KYC-verified Associate starts at 5% commission rate',
            ],
            [
                'category' => self::CATEGORY_SECTION_14,
                'item_key' => 'sec14_5_commissionable_brokerage_formula',
                'item_number' => 5,
                'title' => 'Commissionable Brokerage Formula',
                'default_state' => 'gross - gst - external_share',
                'required_decision' => 'CA/contract confirmation on GST treatment and cleared receipt timing',
            ],
            [
                'category' => self::CATEGORY_SECTION_14,
                'item_key' => 'sec14_6_sale_eligibility_milestone',
                'item_number' => 6,
                'title' => 'Sale Eligibility Milestone',
                'default_state' => 'Full payment + cleared brokerage',
                'required_decision' => 'Decide whether Deed/Registry verification is mandatory before payout',
            ],
            [
                'category' => self::CATEGORY_SECTION_14,
                'item_key' => 'sec14_7_rank_snapshot_date',
                'item_number' => 7,
                'title' => 'Rank Snapshot Timing',
                'default_state' => 'Post-credit recommendation',
                'required_decision' => 'Confirm pre-sale vs post-credit rank snapshot date on plot commissions',
            ],
            [
                'category' => self::CATEGORY_SECTION_14,
                'item_key' => 'sec14_8_payout_cycle_and_threshold',
                'item_number' => 8,
                'title' => 'Payout Cycle & Minimum Threshold',
                'default_state' => 'Monthly, manual release',
                'required_decision' => 'Confirm cycle close day and minimum payable threshold before carry-forward',
            ],
            [
                'category' => self::CATEGORY_SECTION_14,
                'item_key' => 'sec14_9_deductions_tds_process_loan',
                'item_number' => 9,
                'title' => 'Statutory & Operational Deductions',
                'default_state' => 'TDS unconfigured; Process Charge OFF',
                'required_decision' => 'CA-verified TDS rate (PAN/no-PAN) & written consent for loan/process deductions',
            ],
            [
                'category' => self::CATEGORY_SECTION_14,
                'item_key' => 'sec14_10_19_20_percent_cap',
                'item_number' => 10,
                'title' => '19% / 20% Rank Guardrail',
                'default_state' => 'Disabled (18% hard cap)',
                'required_decision' => 'Keep V1 18% hard cap active or supply signed executive policy migration',
            ],
            [
                'category' => self::CATEGORY_SECTION_14,
                'item_key' => 'sec14_11_reward_rules_and_expiry',
                'item_number' => 11,
                'title' => 'Reward Catalog & Delivery Terms',
                'default_state' => 'Draft catalog only',
                'required_decision' => 'Approve reward claim time limit, GST/delivery handling, cash alternative, expiry',
            ],
            [
                'category' => self::CATEGORY_SECTION_14,
                'item_key' => 'sec14_12_legal_entity_and_rera_role',
                'item_number' => 12,
                'title' => 'Legal Entity & Agency Role',
                'default_state' => 'Configurable RERA fields',
                'required_decision' => 'Legal counsel sign-off (RERA Sec 9/10 & Direct Selling Rules compliance)',
            ],

            // CA & Finance Sign-Off
            [
                'category' => self::CATEGORY_CA_FINANCE,
                'item_key' => 'ca_tds_rates_verified',
                'item_number' => 1,
                'title' => 'CA Verification of Sec 194H / 194O TDS Rules',
                'default_state' => 'Pending CA certificate',
                'required_decision' => 'Verify deduction percentages (with/without PAN) and monthly threshold caps',
            ],
            [
                'category' => self::CATEGORY_CA_FINANCE,
                'item_key' => 'ca_gst_brokerage_reconciliation',
                'item_number' => 2,
                'title' => 'GST & Cleared Brokerage Accounting Reconciliation',
                'default_state' => 'Pending CA sign-off',
                'required_decision' => 'Confirm invoice matching on cleared brokerage vs refundable plot booking',
            ],

            // RERA & Legal Checklists
            [
                'category' => self::CATEGORY_RERA_LEGAL,
                'item_key' => 'rera_project_registrations_audited',
                'item_number' => 1,
                'title' => 'Project RERA Registration & Promoter Verification',
                'default_state' => 'Active project audit required',
                'required_decision' => 'Verify every public-listed project has valid RERA number and status',
            ],
            [
                'category' => self::CATEGORY_RERA_LEGAL,
                'item_key' => 'rera_agent_agreement_and_policies',
                'item_number' => 2,
                'title' => 'Associate DSA Contract & Public Legal Policies',
                'default_state' => 'Privacy, Terms, Refund & RERA pages active',
                'required_decision' => 'Confirm Associate onboarding contract and public disclosures match legal draft',
            ],

            // Security & Operational Readiness
            [
                'category' => self::CATEGORY_SECURITY_OPS,
                'item_key' => 'sec_kyc_encryption_and_audit',
                'item_number' => 1,
                'title' => 'KYC/PAN/Bank Masking, Encryption & View Auditing',
                'default_state' => 'AES-256 Laravel casts + AuditLog',
                'required_decision' => 'Verify PAN & Bank attributes are hidden from arrays and audited on access',
            ],
            [
                'category' => self::CATEGORY_SECURITY_OPS,
                'item_key' => 'sec_backup_restore_verified',
                'item_number' => 2,
                'title' => 'Database Backup & Restore Checksum Verification',
                'default_state' => 'Pending snapshot test',
                'required_decision' => 'Execute ops:backup-verify and confirm checksum integrity passes before launch',
            ],
            [
                'category' => self::CATEGORY_SECURITY_OPS,
                'item_key' => 'sec_production_env_hardening',
                'item_number' => 3,
                'title' => 'Production Environment Hardening (APP_DEBUG, HTTPS, Session)',
                'default_state' => 'Review .env.production.example',
                'required_decision' => 'Confirm APP_DEBUG=false, SESSION_ENCRYPT=true, SESSION_SECURE_COOKIE=true in prod',
            ],
        ];

        foreach ($definitions as $item) {
            ComplianceChecklist::query()->firstOrCreate(
                ['item_key' => $item['item_key']],
                $item,
            );
        }
    }

    /**
     * Build the Phase 6 Governance, Section 14 Sign-Off, Security & RERA/CA dashboard payload.
     *
     * @return array<string, mixed>
     */
    public function getDashboardPayload(): array
    {
        $this->ensureDefaultItems();

        $settings = CompanySettings::query()->latest('policy_version')->firstOrFail();
        $allItems = ComplianceChecklist::query()
            ->with('signer')
            ->orderBy('category')
            ->orderBy('item_number')
            ->get();

        $section14Items = $allItems->where('category', self::CATEGORY_SECTION_14)->values();
        $caItems = $allItems->where('category', self::CATEGORY_CA_FINANCE)->values();
        $reraItems = $allItems->where('category', self::CATEGORY_RERA_LEGAL)->values();
        $securityItems = $allItems->where('category', self::CATEGORY_SECURITY_OPS)->values();

        $signedSection14 = $section14Items->where('status', 'SIGNED_OFF')->count();
        $totalSection14 = $section14Items->count();

        $projects = Project::query()
            ->withCount('plots')
            ->orderBy('name')
            ->get();

        $reraRegisteredCount = $projects->filter(
            static fn (Project $project): bool => filled($project->rera_number)
                && strtoupper((string) $project->rera_status) === 'REGISTERED',
        )->count();

        $associatesTotal = Associate::query()->count();
        $kycVerifiedCount = Associate::query()->where('kyc_status', KycStatus::Verified->value)->count();
        $kycViewAuditCount = AuditLog::query()->where('action', 'ASSOCIATE_KYC_VIEWED')->count();
        $kycUpdateAuditCount = AuditLog::query()->where('action', 'ASSOCIATE_KYC_UPDATED')->count();

        $sampleAssociate = Associate::query()->first();
        $serializedKeys = $sampleAssociate !== null ? array_keys($sampleAssociate->toArray()) : [];
        $kycAttributesHidden = ! in_array('pan_encrypted', $serializedKeys, true)
            && ! in_array('bank_account_encrypted', $serializedKeys, true);

        $backupDir = storage_path('app/backups');
        $backups = [];
        if (File::isDirectory($backupDir)) {
            $backups = collect(File::files($backupDir))
                ->filter(static fn ($file): bool => str_ends_with($file->getFilename(), '.json'))
                ->sortByDesc(static fn ($file): int => $file->getMTime())
                ->take(10)
                ->map(static fn ($file): array => [
                    'filename' => $file->getFilename(),
                    'size_kb' => round($file->getSize() / 1024, 2),
                    'modified_at' => date('Y-m-d H:i:s', $file->getMTime()),
                ])
                ->values()
                ->all();
        }

        $securityPosture = [
            [
                'label' => 'Application Encryption Key (APP_KEY)',
                'passed' => filled(config('app.key')),
                'detail' => filled(config('app.key')) ? 'Configured' : 'Missing APP_KEY',
            ],
            [
                'label' => 'Debug Mode Disabled for Production (APP_DEBUG=false)',
                'passed' => ! (bool) config('app.debug'),
                'detail' => config('app.debug') ? 'Currently true (OK in local dev; must be false in production)' : 'Disabled (production-safe)',
            ],
            [
                'label' => 'Encrypted Session Driver (SESSION_ENCRYPT)',
                'passed' => (bool) config('session.encrypt'),
                'detail' => config('session.encrypt') ? 'Encrypted' : 'Plaintext session payload (set SESSION_ENCRYPT=true in prod)',
            ],
            [
                'label' => 'HttpOnly Session Cookies',
                'passed' => (bool) config('session.http_only'),
                'detail' => config('session.http_only') ? 'Enabled' : 'Disabled',
            ],
            [
                'label' => 'Associate KYC/PAN/Bank Model Hidden Attributes',
                'passed' => $kycAttributesHidden,
                'detail' => $kycAttributesHidden ? 'pan_encrypted & bank_account_encrypted excluded from JSON/array output' : 'Sensitive fields exposed',
            ],
            [
                'label' => 'Section 14 Owner Policy Sign-Off Progress',
                'passed' => $signedSection14 === $totalSection14 && $totalSection14 === 12,
                'detail' => "{$signedSection14} / {$totalSection14} decisions signed off",
            ],
            [
                'label' => 'Live Payout Gate Status',
                'passed' => (bool) $settings->live_payout_enabled,
                'detail' => $settings->configurationStatus(),
            ],
        ];

        return [
            'settings' => $settings,
            'section14Items' => $section14Items,
            'caItems' => $caItems,
            'reraItems' => $reraItems,
            'securityItems' => $securityItems,
            'signedSection14' => $signedSection14,
            'totalSection14' => $totalSection14,
            'projects' => $projects,
            'reraRegisteredCount' => $reraRegisteredCount,
            'associatesTotal' => $associatesTotal,
            'kycVerifiedCount' => $kycVerifiedCount,
            'kycViewAuditCount' => $kycViewAuditCount,
            'kycUpdateAuditCount' => $kycUpdateAuditCount,
            'kycAttributesHidden' => $kycAttributesHidden,
            'securityPosture' => $securityPosture,
            'backups' => $backups,
            'recentAudits' => AuditLog::query()->with('actor')->latest()->limit(30)->get(),
        ];
    }

    /**
     * Record a signed-off or blocked decision for a Section 14, CA, RERA, or Security checklist item.
     *
     * @param  array{status: string, decision_notes: string}  $data
     */
    public function signOffItem(User $actor, ComplianceChecklist $item, array $data): ServiceResult
    {
        $allowed = match ($item->category) {
            self::CATEGORY_CA_FINANCE => $actor->hasRole(UserRole::SuperAdmin, UserRole::FinanceAdmin),
            self::CATEGORY_RERA_LEGAL => $actor->hasRole(UserRole::SuperAdmin, UserRole::ProjectManager),
            default => $actor->hasRole(UserRole::SuperAdmin),
        };

        if (! $allowed) {
            throw new UnauthorizedActionException("Your role cannot sign off items in category {$item->category}.");
        }

        return $this->runInTransaction(function () use ($actor, $item, $data): ServiceResult {
            $before = [
                'status' => $item->status,
                'decision_notes' => $item->decision_notes,
            ];

            $status = strtoupper(trim($data['status']));
            if (! in_array($status, ['PENDING', 'SIGNED_OFF', 'BLOCKED'], true)) {
                throw new BusinessRuleException('Invalid checklist sign-off status.', 'INVALID_STATUS');
            }

            $item->update([
                'status' => $status,
                'decision_notes' => trim($data['decision_notes']),
                'signed_off_by' => $status === 'PENDING' ? null : $actor->id,
                'signed_off_at' => $status === 'PENDING' ? null : now(),
            ]);

            $this->recordAudit(
                action: 'COMPLIANCE_ITEM_UPDATED',
                entityType: ComplianceChecklist::class,
                entityId: $item->id,
                before: $before,
                after: [
                    'status' => $status,
                    'decision_notes' => $item->decision_notes,
                ],
                reason: "Checklist [{$item->item_key}] updated by {$actor->email}",
            );

            return $this->ok("Checklist item '{$item->title}' marked as {$status}.", $item);
        });
    }

    /**
     * Enforce that all 12 Section 14 decisions are SIGNED_OFF before toggling live_payout_enabled = true.
     */
    public function completeGoLiveGate(User $actor, string $reason): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin)) {
            throw new UnauthorizedActionException('Only Super Admin can authorize the Owner Go-Live Sign-Off Gate.');
        }

        return $this->runInTransaction(function () use ($actor, $reason): ServiceResult {
            $this->ensureDefaultItems();

            $settings = CompanySettings::query()->latest('policy_version')->lockForUpdate()->firstOrFail();

            if ($settings->qualification_period === null || $settings->self_target_mode === null) {
                throw new BusinessRuleException(
                    'Select Qualification Period and Self Business Target Mode in Company Policy before Owner Go-Live sign-off.',
                    'NEEDS_CONFIGURATION',
                );
            }

            $unsignedCount = ComplianceChecklist::query()
                ->where('category', self::CATEGORY_SECTION_14)
                ->where('status', '!=', 'SIGNED_OFF')
                ->count();

            if ($unsignedCount > 0) {
                throw new BusinessRuleException(
                    "All 12 Section 14 Owner decisions must be SIGNED_OFF before enabling live payouts ({$unsignedCount} pending/blocked).",
                    'SECTION_14_INCOMPLETE',
                );
            }

            $before = $settings->toArray();

            $settings->update([
                'live_payout_enabled' => true,
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);

            $this->recordAudit(
                action: 'OWNER_GOLIVE_SIGNED_OFF',
                entityType: CompanySettings::class,
                entityId: $settings->id,
                before: $before,
                after: $settings->fresh()->toArray(),
                reason: $reason,
            );

            return $this->ok('All 12 Section 14 decisions verified. Live Payouts are now ACTIVE.', $settings);
        });
    }

    /**
     * Generate a portable JSON database backup snapshot, compute SHA-256, and verify restore readability.
     */
    public function runSystemBackupSnapshot(?User $actor = null): ServiceResult
    {
        if ($actor !== null && ! $actor->hasRole(UserRole::SuperAdmin)) {
            throw new UnauthorizedActionException('Only Super Admin can execute system backup verification.');
        }

        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);

        $tables = [
            'company_settings' => CompanySettings::query()->get()->toArray(),
            'rank_slabs' => RankSlab::query()->get()->toArray(),
            'users_count' => User::query()->count(),
            'associates_count' => Associate::query()->count(),
            'projects' => Project::query()->get()->toArray(),
            'plots_count' => Plot::query()->count(),
            'bookings_count' => Booking::query()->count(),
            'brokerage_receipts_count' => BrokerageReceipt::query()->count(),
            'commission_ledgers_count' => CommissionLedger::query()->count(),
            'payout_batches_count' => PayoutBatch::query()->count(),
            'reward_claims_count' => RewardClaim::query()->count(),
            'compliance_checklists' => ComplianceChecklist::query()->get()->toArray(),
        ];

        $payload = [
            'generated_at' => now()->toIso8601String(),
            'app_name' => config('app.name'),
            'db_connection' => config('database.default'),
            'data' => $tables,
        ];

        $jsonBody = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $checksum = hash('sha256', $jsonBody);

        $envelope = json_encode([
            'sha256' => $checksum,
            'payload' => $payload,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $filename = 'backup_snapshot_'.now()->format('Ymd_His').'_'.substr($checksum, 0, 8).'.json';
        $fullPath = $backupDir.DIRECTORY_SEPARATOR.$filename;
        File::put($fullPath, $envelope);

        // Verify restore readability & SHA-256 integrity
        $rawReadBack = File::get($fullPath);
        $decoded = json_decode($rawReadBack, true, 512, JSON_THROW_ON_ERROR);
        $reencodedPayload = json_encode($decoded['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $verifiedChecksum = hash('sha256', $reencodedPayload);

        if (! hash_equals((string) ($decoded['sha256'] ?? ''), $verifiedChecksum)) {
            throw new BusinessRuleException('Backup restore verification failed checksum validation.', 'BACKUP_VERIFY_FAILED');
        }

        if ($actor !== null) {
            $this->recordAudit(
                action: 'SYSTEM_BACKUP_VERIFIED',
                entityType: ComplianceChecklist::class,
                entityId: 0,
                after: [
                    'filename' => $filename,
                    'sha256' => $verifiedChecksum,
                    'bytes' => strlen($rawReadBack),
                ],
                reason: 'Manual Admin backup & restore checksum check passed',
            );
        }

        return $this->ok(
            "Backup snapshot {$filename} written and restore checksum verified ({$verifiedChecksum}).",
            [
                'filename' => $filename,
                'path' => $fullPath,
                'sha256' => $verifiedChecksum,
                'bytes' => strlen($rawReadBack),
            ],
            201,
        );
    }
}
