<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\KycStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Associate;
use App\Models\AssociateSponsorHistory;
use App\Models\Booking;
use App\Models\CompanySettings;
use App\Models\User;
use App\Support\ServiceResult;
use App\Traits\NormalizesContact;
use App\Traits\PreventsCircularHierarchy;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AssociateService extends BaseService
{
    use NormalizesContact;
    use PreventsCircularHierarchy;

    public function listAssociates(?string $search = null, ?string $kycFilter = null, ?string $statusFilter = null): LengthAwarePaginator
    {
        return Associate::query()
            ->with(['user', 'sponsor.user', 'rankSlab'])
            ->when($search !== null && trim($search) !== '', function ($query) use ($search): void {
                $term = '%'.trim($search).'%';
                $query->where(function ($q) use ($term): void {
                    $q->where('associate_code', 'like', $term)
                        ->orWhere('referral_code', 'like', $term)
                        ->orWhereHas('user', function ($userQuery) use ($term): void {
                            $userQuery->where('name', 'like', $term)
                                ->orWhere('mobile', 'like', $term)
                                ->orWhere('email', 'like', $term);
                        });
                });
            })
            ->when($kycFilter !== null && $kycFilter !== '', function ($query) use ($kycFilter): void {
                $query->where('kyc_status', $kycFilter);
            })
            ->when($statusFilter !== null && $statusFilter !== '', function ($query) use ($statusFilter): void {
                $query->where('status', $statusFilter);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * Update an Associate's basic contact details and account status (Super Admin / Sales Admin).
     *
     * @param  array{name: string, email: string, mobile: string, status: string, reason: string}  $data
     */
    public function updateBasicInfo(
        User $actor,
        Associate $associate,
        array $data,
        ?UploadedFile $panFile = null,
        ?UploadedFile $bankFile = null,
        ?UploadedFile $aadharFile = null,
    ): ServiceResult {
        if (! $actor->canAccess('module.associates.edit')) {
            throw new UnauthorizedActionException('You do not have permission to edit Associate details.');
        }

        return $this->runInTransaction(function () use ($actor, $associate, $data, $panFile, $bankFile, $aadharFile): ServiceResult {
            $locked = Associate::query()->with('user')->lockForUpdate()->findOrFail($associate->id);
            $user = $locked->user;

            if ($user === null) {
                throw new BusinessRuleException('Associate user record missing.', 'MISSING_USER');
            }

            $normalizedMobile = $this->normalizeMobile($data['mobile']);
            $normalizedEmail = $this->normalizeEmail($data['email']);

            if ($normalizedMobile === null || strlen($normalizedMobile) !== 10) {
                throw new BusinessRuleException('Enter a valid 10-digit Indian mobile number.', 'INVALID_MOBILE');
            }

            $before = [
                'name' => $user->name,
                'email' => $user->email,
                'mobile' => $user->mobile,
                'status' => $locked->status,
            ];

            $user->update([
                'name' => trim($data['name']),
                'email' => $normalizedEmail,
                'mobile' => $normalizedMobile,
                'status' => $data['status'],
            ]);

            $newSponsorId = $locked->sponsor_id;
            if (! $locked->isLeadershipAccount() && ! empty($data['sponsor_id'])) {
                $candidateSponsorId = (int) $data['sponsor_id'];
                if ($candidateSponsorId !== (int) $locked->sponsor_id) {
                    $newSponsor = Associate::query()->findOrFail($candidateSponsorId);
                    $this->assertNoCircularHierarchy(
                        $locked->id,
                        $newSponsor->id,
                        static fn (int $id): ?int => Associate::query()->whereKey($id)->value('sponsor_id'),
                    );

                    AssociateSponsorHistory::query()->create([
                        'associate_id' => $locked->id,
                        'previous_sponsor_id' => $locked->sponsor_id,
                        'new_sponsor_id' => $newSponsor->id,
                        'changed_by' => $actor->id,
                        'approved_by' => $actor->id,
                        'reason' => $data['reason'],
                    ]);

                    $newSponsorId = $newSponsor->id;
                }
            }

            $allowLegacyEdit = (bool) (CompanySettings::query()->latest('policy_version')->value('show_legacy_business_fields') ?? true);

            $panDocPath = $locked->pan_document_path;
            if ($panFile !== null) {
                $panDocPath = Storage::disk('local')->putFile("kyc-docs/{$locked->id}", $panFile);
            }

            $bankProofPath = $locked->bank_proof_path;
            if ($bankFile !== null) {
                $bankProofPath = Storage::disk('local')->putFile("kyc-docs/{$locked->id}", $bankFile);
            }

            $aadharDocPath = $locked->aadhar_document_path;
            if ($aadharFile !== null) {
                $aadharDocPath = Storage::disk('local')->putFile("kyc-docs/{$locked->id}", $aadharFile);
            }

            $locked->update([
                'status' => $data['status'],
                'sponsor_id' => $newSponsorId,
                'rank_slab_id' => $locked->isLeadershipAccount() ? $locked->rank_slab_id : ($data['rank_slab_id'] ?? $locked->rank_slab_id),
                'father_husband_name' => $data['father_husband_name'] ?? $locked->father_husband_name,
                'gender' => $data['gender'] ?? $locked->gender,
                'religion' => $data['religion'] ?? $locked->religion,
                'caste' => $data['caste'] ?? $locked->caste,
                'address' => $data['address'] ?? $locked->address,
                'country' => $data['country'] ?? $locked->country,
                'state' => $data['state'] ?? $locked->state,
                'district' => $data['district'] ?? $locked->district,
                'city' => $data['city'] ?? $locked->city,
                'landmark' => $data['landmark'] ?? $locked->landmark,
                'pincode' => $data['pincode'] ?? $locked->pincode,
                'date_of_birth' => $data['date_of_birth'] ?? $locked->date_of_birth,
                'pan_encrypted' => ! empty($data['pan_number']) ? strtoupper(trim((string) $data['pan_number'])) : $locked->pan_encrypted,
                'aadhar_number' => $data['aadhar_number'] ?? $locked->aadhar_number,
                'nominee_name' => $data['nominee_name'] ?? $locked->nominee_name,
                'nominee_relation' => $data['nominee_relation'] ?? $locked->nominee_relation,
                'account_holder_name' => $data['account_holder_name'] ?? $locked->account_holder_name,
                'bank_account_encrypted' => ! empty($data['bank_account_number']) ? trim((string) $data['bank_account_number']) : $locked->bank_account_encrypted,
                'ifsc_code' => ! empty($data['ifsc_code']) ? strtoupper(trim((string) $data['ifsc_code'])) : $locked->ifsc_code,
                'bank_name' => $data['bank_name'] ?? $locked->bank_name,
                'branch_name' => $data['branch_name'] ?? $locked->branch_name,
                'account_type' => $data['account_type'] ?? $locked->account_type,
                'pan_document_path' => $panDocPath,
                'bank_proof_path' => $bankProofPath,
                'aadhar_document_path' => $aadharDocPath,
                'legacy_self_business' => ($allowLegacyEdit && array_key_exists('legacy_self_business', $data)) ? round((float) ($data['legacy_self_business'] ?? 0), 2) : $locked->legacy_self_business,
                'legacy_group_business' => ($allowLegacyEdit && array_key_exists('legacy_group_business', $data)) ? round((float) ($data['legacy_group_business'] ?? 0), 2) : $locked->legacy_group_business,
                'reward_starting_rank_level' => ($allowLegacyEdit && array_key_exists('reward_starting_rank_level', $data)) ? ($data['reward_starting_rank_level'] ?: null) : $locked->reward_starting_rank_level,
            ]);

            $this->recordAudit(
                action: 'ASSOCIATE_PROFILE_UPDATED',
                entityType: Associate::class,
                entityId: $locked->id,
                before: $before,
                after: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'mobile' => $user->mobile,
                    'status' => $locked->status,
                ],
                reason: $data['reason'],
            );

            return $this->ok("Associate {$locked->associate_code} updated.", $locked->fresh());
        });
    }

    /**
     * Soft-delete a mistakenly added Associate when no downline, booking, or commission ledger depends on them.
     */
    public function softDeleteAssociate(User $actor, Associate $associate, ?string $reason = null): ServiceResult
    {
        if (! $actor->canAccess('module.associates.delete') && ! $actor->canAccess('sub.associates.report.delete')) {
            throw new UnauthorizedActionException('You do not have permission to delete Associates.');
        }

        return $this->runInTransaction(function () use ($associate, $reason): ServiceResult {
            $locked = Associate::query()->with('user')->lockForUpdate()->findOrFail($associate->id);

            if ($locked->isLeadershipAccount()) {
                throw new BusinessRuleException('Director and Company ID leadership accounts cannot be deleted.', 'LEADERSHIP_CANNOT_DELETE');
            }

            if ($locked->downlines()->exists()) {
                throw new BusinessRuleException('Cannot delete Associate who already has downline team members.', 'ASSOCIATE_HAS_DOWNLINES');
            }

            if (Booking::query()->where('seller_associate_id', $locked->id)->exists()) {
                throw new BusinessRuleException('Cannot delete Associate linked to plot bookings.', 'ASSOCIATE_HAS_BOOKINGS');
            }

            if ($locked->commissionLedgers()->exists()) {
                throw new BusinessRuleException('Cannot delete Associate with commission ledger entries.', 'ASSOCIATE_HAS_COMMISSIONS');
            }

            $before = $locked->only(['associate_code', 'status', 'sponsor_id']);

            $allowLegacyEdit = (bool) (CompanySettings::query()->latest('policy_version')->value('show_legacy_business_fields') ?? true);

            $panDocPath = $locked->pan_document_path;
            if ($panFile !== null) {
                $panDocPath = Storage::disk('local')->putFile("kyc-docs/{$locked->id}", $panFile);
            }

            $bankProofPath = $locked->bank_proof_path;
            if ($bankFile !== null) {
                $bankProofPath = Storage::disk('local')->putFile("kyc-docs/{$locked->id}", $bankFile);
            }

            $aadharDocPath = $locked->aadhar_document_path;
            if ($aadharFile !== null) {
                $aadharDocPath = Storage::disk('local')->putFile("kyc-docs/{$locked->id}", $aadharFile);
            }

            $locked->update(['status' => 'INACTIVE']);
            if ($locked->user !== null) {
                $locked->user->update(['status' => 'INACTIVE']);
            }
            $locked->delete();

            $this->recordAudit(
                action: 'ASSOCIATE_SOFT_DELETED',
                entityType: Associate::class,
                entityId: $locked->id,
                before: $before,
                after: ['deleted_at' => now()->toIso8601String(), 'status' => 'INACTIVE'],
                reason: $reason ?: "Soft-deleted associate {$locked->associate_code}",
            );

            return $this->ok("Associate {$locked->associate_code} deleted (soft-deleted).");
        });
    }

    /**
     * Allow Super Admin / Sales Admin to reset an Associate's login password.
     */
    public function updatePassword(User $actor, Associate $associate, string $password, ?string $reason = null): ServiceResult
    {
        if (! $actor->canAccess('module.associates.edit')) {
            throw new UnauthorizedActionException('You do not have permission to change Associate password.');
        }

        return $this->runInTransaction(function () use ($associate, $password, $reason): ServiceResult {
            $locked = Associate::query()->with('user')->lockForUpdate()->findOrFail($associate->id);
            $user = $locked->user;

            if ($user === null) {
                throw new BusinessRuleException('Associate user record missing.', 'MISSING_USER');
            }

            $user->update([
                'password' => $password,
            ]);

            $this->recordAudit(
                action: 'ASSOCIATE_PASSWORD_RESET',
                entityType: Associate::class,
                entityId: $locked->id,
                before: [],
                after: ['associate_code' => $locked->associate_code],
                reason: ($reason !== null && trim($reason) !== '') ? trim($reason) : 'Admin changed associate login password',
            );

            return $this->ok("Password updated for {$locked->associate_code} ({$user->name}).", $locked->fresh());
        });
    }

    /**
     * Create an Associate from the Admin panel under an active sponsor (zero joining payout).
     *
     * @param  array{name: string, email: string, mobile: string, sponsor_code: string, password: string}  $data
     */
    public function createAssociateByAdmin(User $actor, array $data): ServiceResult
    {
        if (! $actor->canAccess('module.associates.create')) {
            throw new UnauthorizedActionException('You do not have permission to onboard Associates.');
        }

        return $this->runInTransaction(function () use ($actor, $data): ServiceResult {
            $normalizedMobile = $this->normalizeMobile($data['mobile']);
            $associateCode = $this->generateUniqueAssociateCode();
            $rawEmail = isset($data['email']) ? trim((string) $data['email']) : '';
            $normalizedEmail = $rawEmail !== ''
                ? ($this->normalizeEmail($rawEmail) ?? strtolower($associateCode).'@associate.local')
                : strtolower($associateCode).'@associate.local';

            if ($normalizedMobile === null || strlen($normalizedMobile) !== 10) {
                throw new BusinessRuleException('Enter a valid 10-digit Indian mobile number.', 'INVALID_MOBILE');
            }

            $sponsorCode = strtoupper(trim($data['sponsor_code']));
            $sponsor = Associate::query()
                ->with('user')
                ->where('referral_code', $sponsorCode)
                ->orWhere('associate_code', $sponsorCode)
                ->first();

            if ($sponsor === null || ! $sponsor->isActive() || $sponsor->user === null || ! $sponsor->user->isActive()) {
                throw new BusinessRuleException('Unknown or inactive sponsor code.', 'INVALID_SPONSOR');
            }

            $user = User::query()->create([
                'name' => trim($data['name']),
                'email' => $normalizedEmail,
                'mobile' => $normalizedMobile,
                'password' => $data['password'],
                'role' => UserRole::Associate,
                'status' => 'ACTIVE',
            ]);

            $allowLegacyCreate = (bool) (CompanySettings::query()->latest('policy_version')->value('show_legacy_business_fields') ?? true);

            $associate = Associate::query()->create([
                'user_id' => $user->id,
                'associate_code' => $associateCode,
                'referral_code' => $this->generateUniqueReferralCode(),
                'sponsor_id' => $sponsor->id,
                'rank_slab_id' => $data['rank_slab_id'] ?? null,
                'legacy_self_business' => $allowLegacyCreate ? round((float) ($data['legacy_self_business'] ?? 0), 2) : 0,
                'legacy_group_business' => $allowLegacyCreate ? round((float) ($data['legacy_group_business'] ?? 0), 2) : 0,
                'reward_starting_rank_level' => ($allowLegacyCreate && ! empty($data['reward_starting_rank_level'])) ? (int) $data['reward_starting_rank_level'] : null,
                'father_husband_name' => $data['father_husband_name'] ?? null,
                'gender' => $data['gender'] ?? null,
                'religion' => $data['religion'] ?? null,
                'caste' => $data['caste'] ?? null,
                'address' => $data['address'] ?? null,
                'country' => $data['country'] ?? 'India',
                'state' => $data['state'] ?? null,
                'district' => $data['district'] ?? null,
                'city' => $data['city'] ?? null,
                'landmark' => $data['landmark'] ?? null,
                'pincode' => $data['pincode'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'pan_encrypted' => ! empty($data['pan_number']) ? strtoupper(trim((string) $data['pan_number'])) : null,
                'aadhar_number' => $data['aadhar_number'] ?? null,
                'nominee_name' => $data['nominee_name'] ?? null,
                'nominee_relation' => $data['nominee_relation'] ?? null,
                'kyc_status' => KycStatus::Pending,
                'status' => 'ACTIVE',
                'activated_at' => now(),
            ]);

            $this->assertNoCircularHierarchy(
                $associate->id,
                $sponsor->id,
                static fn (int $id): ?int => Associate::query()->whereKey($id)->value('sponsor_id'),
            );

            AssociateSponsorHistory::query()->create([
                'associate_id' => $associate->id,
                'previous_sponsor_id' => null,
                'new_sponsor_id' => $sponsor->id,
                'changed_by' => $actor->id,
                'approved_by' => $actor->id,
                'reason' => "Admin onboarding under sponsor {$sponsorCode}",
            ]);

            $this->recordAudit(
                action: 'ASSOCIATE_CREATED_BY_ADMIN',
                entityType: Associate::class,
                entityId: $associate->id,
                after: ['associate_code' => $associate->associate_code, 'sponsor_id' => $sponsor->id, 'joining_commission' => 0],
                reason: "Created by {$actor->name}; zero joining payout.",
            );

            return $this->ok("Associate {$associate->associate_code} created successfully.", $associate, 201);
        });
    }

    /**
     * Return masked KYC/bank view and log access for privacy compliance (A16).
     *
     * @return array<string, mixed>
     */
    public function getMaskedProfileForViewer(User $viewer, Associate $associate): array
    {
        $isOwner = $viewer->id === $associate->user_id;
        $canAccessAssociates = $viewer->canAccessAdminPanel() && $viewer->canAccess('module.associates');

        if (! $isOwner && ! $canAccessAssociates) {
            throw new UnauthorizedActionException('You cannot view another member\'s private KYC or bank data.');
        }

        $canViewSensitive = $isOwner
            || $viewer->hasRole(UserRole::SuperAdmin, UserRole::FinanceAdmin)
            || ($canAccessAssociates && $viewer->canAccess('module.associates.approve'));

        $panMasked = $this->maskSensitive($associate->pan_encrypted, 4);
        $bankMasked = $this->maskSensitive($associate->bank_account_encrypted, 4);

        if ($canViewSensitive) {
            $this->recordAudit(
                action: 'ASSOCIATE_KYC_VIEWED',
                entityType: Associate::class,
                entityId: $associate->id,
                reason: "Viewed by {$viewer->role->label()} ({$viewer->email})",
            );
        }

        return [
            'associate' => $associate->load(['user', 'sponsor.user', 'sponsorHistories.previousSponsor.user', 'sponsorHistories.newSponsor.user']),
            'can_edit_kyc' => $canAccessAssociates && $viewer->canAccess('module.associates.approve'),
            'pan_masked' => $canViewSensitive ? $panMasked : 'RESTRICTED',
            'bank_masked' => $canViewSensitive ? $bankMasked : 'RESTRICTED',
            'pan_plain' => $canViewSensitive ? ($associate->pan_encrypted ?: '—') : 'RESTRICTED',
            'bank_plain' => $canViewSensitive ? ($associate->bank_account_encrypted ?: '—') : 'RESTRICTED',
        ];
    }

    /**
     * Update KYC/Bank details and approval status with mandatory reason and audit log.
     *
     * @param  array{kyc_status: string, pan_number?: ?string, bank_account_number?: ?string, ifsc_code?: ?string, bank_name?: ?string, status: string, reason: string}  $data
     */
    public function updateKycAndBank(
        User $actor,
        Associate $associate,
        array $data,
        ?UploadedFile $panFile = null,
        ?UploadedFile $bankFile = null,
        ?UploadedFile $aadharFile = null,
    ): ServiceResult {
        if (! $actor->canAccess('module.associates.approve')) {
            throw new UnauthorizedActionException('You do not have permission to verify KYC & bank details.');
        }

        return $this->runInTransaction(function () use ($associate, $data, $panFile, $bankFile, $aadharFile): ServiceResult {
            $before = [
                'kyc_status' => $associate->kyc_status->value,
                'status' => $associate->status,
                'ifsc_code' => $associate->ifsc_code,
            ];

            $targetKyc = KycStatus::from($data['kyc_status']);

            $panDocPath = $associate->pan_document_path;
            if ($panFile !== null) {
                $panDocPath = Storage::disk('local')->putFile("kyc-docs/{$associate->id}", $panFile);
            }

            $bankProofPath = $associate->bank_proof_path;
            if ($bankFile !== null) {
                $bankProofPath = Storage::disk('local')->putFile("kyc-docs/{$associate->id}", $bankFile);
            }

            $aadharDocPath = $associate->aadhar_document_path;
            if ($aadharFile !== null) {
                $aadharDocPath = Storage::disk('local')->putFile("kyc-docs/{$associate->id}", $aadharFile);
            }

            $panValue = ! empty($data['pan_number']) ? strtoupper(trim((string) $data['pan_number'])) : $associate->pan_encrypted;
            $aadharValue = ! empty($data['aadhar_number']) ? trim((string) $data['aadhar_number']) : $associate->aadhar_number;

            if ($targetKyc === KycStatus::Verified) {
                if (empty($panValue)) {
                    throw new BusinessRuleException('PAN Number is mandatory for KYC verification.', 'PAN_NUMBER_REQUIRED');
                }
                if (empty($aadharValue)) {
                    throw new BusinessRuleException('Aadhaar Number is mandatory for KYC verification.', 'AADHAR_NUMBER_REQUIRED');
                }
                if (empty($panDocPath)) {
                    throw new BusinessRuleException('PAN document upload is mandatory for KYC verification.', 'PAN_DOCUMENT_REQUIRED');
                }
                if (empty($aadharDocPath)) {
                    throw new BusinessRuleException('Aadhaar document upload is mandatory for KYC verification.', 'AADHAR_DOCUMENT_REQUIRED');
                }
            }

            $associate->update([
                'kyc_status' => $targetKyc,
                'kyc_rejection_reason' => $targetKyc === KycStatus::Rejected ? $data['reason'] : null,
                'pan_encrypted' => $panValue,
                'aadhar_number' => $aadharValue,
                'bank_account_encrypted' => $data['bank_account_number'] ?? $associate->bank_account_encrypted,
                'account_holder_name' => $data['account_holder_name'] ?? $associate->account_holder_name,
                'ifsc_code' => isset($data['ifsc_code']) ? strtoupper(trim($data['ifsc_code'])) : $associate->ifsc_code,
                'bank_name' => $data['bank_name'] ?? $associate->bank_name,
                'branch_name' => $data['branch_name'] ?? $associate->branch_name,
                'account_type' => $data['account_type'] ?? $associate->account_type,
                'pan_document_path' => $panDocPath,
                'bank_proof_path' => $bankProofPath,
                'aadhar_document_path' => $aadharDocPath,
                'bank_verified_at' => $targetKyc === KycStatus::Verified ? now() : null,
                'status' => $data['status'],
            ]);

            $this->recordAudit(
                action: 'ASSOCIATE_KYC_UPDATED',
                entityType: Associate::class,
                entityId: $associate->id,
                before: $before,
                after: [
                    'kyc_status' => $targetKyc->value,
                    'status' => $data['status'],
                    'ifsc_code' => $associate->ifsc_code,
                ],
                reason: $data['reason'],
            );

            return $this->ok("KYC & status updated for {$associate->associate_code}.", $associate);
        });
    }

    /**
     * Allow an Associate to submit or update their own PAN, Bank & proof documents for Finance verification.
     * Resets kyc_status to Pending so payouts require explicit Admin/Finance verification.
     *
     * @param  array{pan_number?: ?string, bank_account_number?: ?string, ifsc_code: string, bank_name: string}  $data
     */
    public function submitSelfKycAndBank(
        User $actor,
        Associate $associate,
        array $data,
        ?UploadedFile $panFile = null,
        ?UploadedFile $bankFile = null,
        ?UploadedFile $aadharFile = null,
    ): ServiceResult {
        if ($actor->id !== $associate->user_id) {
            throw new UnauthorizedActionException('You can only submit KYC documents for your own Associate account.');
        }

        return $this->runInTransaction(function () use ($associate, $data, $panFile, $bankFile, $aadharFile): ServiceResult {
            $locked = Associate::query()->lockForUpdate()->findOrFail($associate->id);
            $before = [
                'kyc_status' => $locked->kyc_status->value,
                'ifsc_code' => $locked->ifsc_code,
                'has_pan_doc' => ! empty($locked->pan_document_path),
                'has_bank_doc' => ! empty($locked->bank_proof_path),
            ];

            $panDocPath = $locked->pan_document_path;
            if ($panFile !== null) {
                $panDocPath = Storage::disk('local')->putFile("kyc-docs/{$locked->id}", $panFile);
            }

            $bankProofPath = $locked->bank_proof_path;
            if ($bankFile !== null) {
                $bankProofPath = Storage::disk('local')->putFile("kyc-docs/{$locked->id}", $bankFile);
            }

            $aadharDocPath = $locked->aadhar_document_path;
            if ($aadharFile !== null) {
                $aadharDocPath = Storage::disk('local')->putFile("kyc-docs/{$locked->id}", $aadharFile);
            }

            $panInput = trim((string) ($data['pan_number'] ?? ''));
            $bankInput = trim((string) ($data['bank_account_number'] ?? ''));

            if ($panInput === '' && empty($locked->pan_encrypted)) {
                throw new BusinessRuleException('PAN Number is required for initial KYC submission.', 'PAN_REQUIRED');
            }

            if ($bankInput === '' && empty($locked->bank_account_encrypted)) {
                throw new BusinessRuleException('Bank Account Number is required for initial KYC submission.', 'BANK_ACCOUNT_REQUIRED');
            }

            $allowLegacyEdit = (bool) (CompanySettings::query()->latest('policy_version')->value('show_legacy_business_fields') ?? true);

            $panDocPath = $locked->pan_document_path;
            if ($panFile !== null) {
                $panDocPath = Storage::disk('local')->putFile("kyc-docs/{$locked->id}", $panFile);
            }

            $bankProofPath = $locked->bank_proof_path;
            if ($bankFile !== null) {
                $bankProofPath = Storage::disk('local')->putFile("kyc-docs/{$locked->id}", $bankFile);
            }

            $aadharDocPath = $locked->aadhar_document_path;
            if ($aadharFile !== null) {
                $aadharDocPath = Storage::disk('local')->putFile("kyc-docs/{$locked->id}", $aadharFile);
            }

            $locked->update([
                'pan_encrypted' => $panInput !== '' ? strtoupper($panInput) : $locked->pan_encrypted,
                'bank_account_encrypted' => $bankInput !== '' ? $bankInput : $locked->bank_account_encrypted,
                'account_holder_name' => $data['account_holder_name'] ?? $locked->account_holder_name,
                'ifsc_code' => strtoupper(trim($data['ifsc_code'])),
                'bank_name' => trim($data['bank_name']),
                'branch_name' => $data['branch_name'] ?? $locked->branch_name,
                'account_type' => $data['account_type'] ?? $locked->account_type,
                'pan_document_path' => $panDocPath,
                'bank_proof_path' => $bankProofPath,
                'aadhar_document_path' => $aadharDocPath,
                'kyc_status' => KycStatus::Pending,
                'kyc_rejection_reason' => null,
                'bank_verified_at' => null,
            ]);

            $this->recordAudit(
                action: 'ASSOCIATE_KYC_SELF_SUBMITTED',
                entityType: Associate::class,
                entityId: $locked->id,
                before: $before,
                after: [
                    'kyc_status' => KycStatus::Pending->value,
                    'ifsc_code' => $locked->ifsc_code,
                    'has_pan_doc' => ! empty($panDocPath),
                    'has_bank_doc' => ! empty($bankProofPath),
                ],
                reason: "Associate {$locked->associate_code} submitted self-KYC details and proofs for review",
            );

            return $this->ok('Your KYC details & documents have been submitted for Finance verification.', $locked->fresh());
        });
    }

    public function maskSensitive(?string $value, int $visibleTail = 4): string
    {
        if ($value === null || $value === '') {
            return 'Not Provided';
        }

        $len = strlen($value);
        if ($len <= $visibleTail) {
            return str_repeat('*', $len);
        }

        return str_repeat('*', $len - $visibleTail).substr($value, -$visibleTail);
    }

    private function generateUniqueAssociateCode(): string
    {
        return app(IdFormatService::class)->generate(
            'associate',
            fn (string $code): bool => Associate::query()->where('associate_code', $code)->exists(),
        );
    }

    private function generateUniqueReferralCode(): string
    {
        return app(IdFormatService::class)->generate(
            'referral',
            fn (string $code): bool => Associate::query()->where('referral_code', $code)->exists(),
        );
    }
}
