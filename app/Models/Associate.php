<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\KycStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'associate_code',
    'referral_code',
    'referral_clicks',
    'sponsor_id',
    'kyc_status',
    'pan_encrypted',
    'pan_document_path',
    'bank_account_encrypted',
    'bank_proof_path',
    'ifsc_code',
    'bank_name',
    'bank_verified_at',
    'contract_accepted_at',
    'status',
    'activated_at',
])]
#[Hidden(['pan_encrypted', 'bank_account_encrypted', 'pan_document_path', 'bank_proof_path'])]
class Associate extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kyc_status' => KycStatus::class,
            'pan_encrypted' => 'encrypted',
            'bank_account_encrypted' => 'encrypted',
            'bank_verified_at' => 'datetime',
            'contract_accepted_at' => 'datetime',
            'activated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'sponsor_id');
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

    public function isActive(): bool
    {
        return strtoupper((string) $this->status) === 'ACTIVE';
    }
}
