<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\KycStatus;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;

#[Fillable([
    'user_id',
    'associate_code',
    'referral_code',
    'referral_clicks',
    'sponsor_id',
    'rank_slab_id',
    'commission_rate',
    'legacy_self_business',
    'legacy_group_business',
    'reward_starting_rank_level',
    'leadership_type',
    'father_husband_name',
    'gender',
    'religion',
    'caste',
    'address',
    'country',
    'state',
    'district',
    'city',
    'landmark',
    'pincode',
    'date_of_birth',
    'aadhar_number',
    'nominee_name',
    'nominee_relation',
    'kyc_status',
    'kyc_rejection_reason',
    'pan_encrypted',
    'pan_document_path',
    'aadhar_document_path',
    'bank_account_encrypted',
    'account_holder_name',
    'bank_proof_path',
    'ifsc_code',
    'bank_name',
    'branch_name',
    'account_type',
    'bank_verified_at',
    'contract_accepted_at',
    'status',
    'activated_at',
])]
#[Hidden(['pan_encrypted', 'bank_account_encrypted', 'pan_document_path', 'bank_proof_path'])]
class Associate extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kyc_status' => KycStatus::class,
            'date_of_birth' => 'date',
            'commission_rate' => 'decimal:2',
            'legacy_self_business' => 'decimal:2',
            'legacy_group_business' => 'decimal:2',
            'reward_starting_rank_level' => 'integer',
            'bank_verified_at' => 'datetime',
            'contract_accepted_at' => 'datetime',
            'activated_at' => 'datetime',
        ];
    }

    protected function panEncrypted(): Attribute
    {
        return Attribute::make(
            get: static function (?string $value): ?string {
                if ($value === null || $value === '') {
                    return null;
                }

                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException) {
                    return null;
                }
            },
            set: static fn (?string $value): ?string => ($value === null || $value === '') ? null : Crypt::encryptString($value),
        );
    }

    protected function bankAccountEncrypted(): Attribute
    {
        return Attribute::make(
            get: static function (?string $value): ?string {
                if ($value === null || $value === '') {
                    return null;
                }

                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException) {
                    return null;
                }
            },
            set: static fn (?string $value): ?string => ($value === null || $value === '') ? null : Crypt::encryptString($value),
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'sponsor_id');
    }

    public function rankSlab(): BelongsTo
    {
        return $this->belongsTo(RankSlab::class, 'rank_slab_id');
    }

    public function downlines(): HasMany
    {
        return $this->hasMany(self::class, 'sponsor_id');
    }

    public function sponsorHistories(): HasMany
    {
        return $this->hasMany(AssociateSponsorHistory::class);
    }

    public function businessLedgers(): HasMany
    {
        return $this->hasMany(AssociateBusinessLedger::class)->latest();
    }

    public function commissionLedgers(): HasMany
    {
        return $this->hasMany(CommissionLedger::class)->latest();
    }

    public function loans(): HasMany
    {
        return $this->hasMany(AssociateLoan::class)->latest();
    }

    public function payoutLines(): HasMany
    {
        return $this->hasMany(PayoutLine::class)->latest();
    }

    public function rewardClaims(): HasMany
    {
        return $this->hasMany(RewardClaim::class)->latest();
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class)->latest();
    }

    public function referredCustomers(): HasMany
    {
        return $this->hasMany(User::class, 'referred_by_associate_id')->latest();
    }

    public function referredInquiries(): HasMany
    {
        return $this->hasMany(LandingInquiry::class, 'referred_by_associate_id')->latest();
    }

    public const LEADERSHIP_DIRECTOR_1 = 'DIRECTOR_1';

    public const LEADERSHIP_DIRECTOR_2 = 'DIRECTOR_2';

    public const LEADERSHIP_COMPANY_ID = 'COMPANY_ID';

    public function isActive(): bool
    {
        return strtoupper((string) $this->status) === 'ACTIVE';
    }

    public function effectiveCommissionRate(?float $defaultFallback = null): float
    {
        if ($this->commission_rate !== null) {
            return round((float) $this->commission_rate, 2);
        }

        return round($defaultFallback ?? 5.00, 2);
    }

    public function isLeadershipAccount(): bool
    {
        return false;
    }

    public function leadershipLabel(): ?string
    {
        return null;
    }
}
