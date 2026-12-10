<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\KycStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Associate;
use App\Models\AssociateSponsorHistory;
use App\Models\User;
use App\Support\ServiceResult;
use App\Traits\NormalizesContact;
use App\Traits\PreventsCircularHierarchy;
use Illuminate\Support\Facades\Auth;

class AuthService extends BaseService
{
    use NormalizesContact;
    use PreventsCircularHierarchy;

    /**
     * Authenticate an existing user and return their target dashboard route.
     *
     * @param  array{email: string, password: string}  $credentials
     */
    public function login(array $credentials, bool $remember = false): ServiceResult
    {
        $rawInput = trim((string) ($credentials['email'] ?? ''));
        $email = '';

        if (str_contains($rawInput, '@')) {
            $email = $this->normalizeEmail($rawInput) ?? '';
        } else {
            $associate = Associate::query()
                ->with('user')
                ->whereRaw('UPPER(associate_code) = ?', [strtoupper($rawInput)])
                ->first();

            if ($associate?->user !== null) {
                $email = $associate->user->email;
            } else {
                $mobile = $this->normalizeMobile($rawInput);
                if ($mobile !== null) {
                    $userByMobile = User::query()->where('mobile', $mobile)->first();
                    if ($userByMobile !== null) {
                        $email = $userByMobile->email;
                    }
                }
            }
        }

        if ($email === '' || ! Auth::attempt(['email' => $email, 'password' => $credentials['password']], $remember)) {
            return $this->fail(
                'Invalid email / Associate ID or password.',
                ['email' => 'Invalid email / Associate ID or password.'],
                422,
            );
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->isActive()) {
            Auth::logout();

            return $this->fail(
                'Your account is inactive or suspended. Please contact Super Admin.',
                ['email' => 'Account is inactive or suspended.'],
                403,
            );
        }

        request()->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        $this->recordAudit(
            action: 'USER_LOGIN',
            entityType: User::class,
            entityId: $user->id,
            after: ['role' => $user->role->value],
        );

        $redirectRoute = match (true) {
            $user->canAccessAdminPanel() => 'admin.dashboard',
            $user->role === UserRole::Customer => 'customer.dashboard',
            default => 'associate.dashboard',
        };

        return $this->ok("Welcome back, {$user->name}.", [
            'user' => $user,
            'redirect_route' => $redirectRoute,
        ]);
    }

    /**
     * Register a new Associate under a verified active sponsor (no joining bonus created).
     *
     * @param  array{name: string, email: string, mobile: string, sponsor_code: string, password: string}  $data
     */
    public function registerAssociate(array $data): ServiceResult
    {
        return $this->runInTransaction(function () use ($data): ServiceResult {
            $normalizedMobile = $this->normalizeMobile($data['mobile']);
            $normalizedEmail = $this->normalizeEmail($data['email']);

            if ($normalizedMobile === null || strlen($normalizedMobile) !== 10) {
                throw new BusinessRuleException(
                    'Please enter a valid 10-digit Indian mobile number.',
                    'INVALID_MOBILE',
                );
            }

            if ($normalizedEmail === null) {
                throw new BusinessRuleException(
                    'Please provide a valid email address.',
                    'INVALID_EMAIL',
                );
            }

            $sponsorCode = strtoupper(trim($data['sponsor_code']));

            $sponsor = Associate::query()
                ->with('user')
                ->where(function ($query) use ($sponsorCode): void {
                    $query->where('referral_code', $sponsorCode)
                        ->orWhere('associate_code', $sponsorCode);
                })
                ->first();

            if ($sponsor === null || ! $sponsor->isActive() || $sponsor->user === null || ! $sponsor->user->isActive()) {
                throw new BusinessRuleException(
                    'The provided Sponsor Code is unknown or inactive. Registration requires an active sponsor.',
                    'INVALID_SPONSOR',
                );
            }

            $user = User::query()->create([
                'name' => trim($data['name']),
                'email' => $normalizedEmail,
                'mobile' => $normalizedMobile,
                'password' => $data['password'],
                'role' => UserRole::Associate,
                'status' => 'ACTIVE',
                'last_login_at' => now(),
            ]);

            $associateCode = $this->generateUniqueAssociateCode();
            $referralCode = $this->generateUniqueReferralCode();

            $associate = Associate::query()->create([
                'user_id' => $user->id,
                'associate_code' => $associateCode,
                'referral_code' => $referralCode,
                'sponsor_id' => $sponsor->id,
                'kyc_status' => KycStatus::Pending,
                'contract_accepted_at' => now(),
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
                'changed_by' => $user->id,
                'approved_by' => null,
                'reason' => 'Initial associate registration via sponsor code '.$sponsorCode,
            ]);

            $this->recordAudit(
                action: 'ASSOCIATE_REGISTERED',
                entityType: Associate::class,
                entityId: $associate->id,
                after: [
                    'associate_code' => $associateCode,
                    'referral_code' => $referralCode,
                    'sponsor_id' => $sponsor->id,
                    'joining_commission' => 0,
                ],
                reason: 'Self-registration with active sponsor; zero joining income generated.',
            );

            Auth::login($user);
            request()->session()->regenerate();

            return $this->ok(
                "Registration successful! Your Associate ID is {$associateCode}.",
                [
                    'user' => $user,
                    'associate' => $associate,
                ],
                201,
            );
        });
    }

    /**
     * Register a Plot Buyer / Customer portal account (no sponsor code required).
     *
     * @param  array{name: string, email: string, mobile: string, referral_code?: ?string, password: string}  $data
     */
    public function registerCustomer(array $data): ServiceResult
    {
        return $this->runInTransaction(function () use ($data): ServiceResult {
            $normalizedMobile = $this->normalizeMobile($data['mobile']);
            $normalizedEmail = $this->normalizeEmail($data['email']);

            if ($normalizedMobile === null || strlen($normalizedMobile) !== 10) {
                throw new BusinessRuleException(
                    'Please enter a valid 10-digit Indian mobile number.',
                    'INVALID_MOBILE',
                );
            }

            if ($normalizedEmail === null) {
                throw new BusinessRuleException(
                    'Please provide a valid email address.',
                    'INVALID_EMAIL',
                );
            }

            $referredByAssociateId = null;
            $refCode = strtoupper(trim((string) ($data['referral_code'] ?? session('referral_code', ''))));
            if ($refCode !== '') {
                $referrer = Associate::query()
                    ->where('status', 'ACTIVE')
                    ->where(function ($query) use ($refCode): void {
                        $query->where('referral_code', $refCode)
                            ->orWhere('associate_code', $refCode);
                    })
                    ->first();

                $referredByAssociateId = $referrer?->id;
            }

            $user = User::query()->create([
                'name' => trim($data['name']),
                'email' => $normalizedEmail,
                'mobile' => $normalizedMobile,
                'password' => $data['password'],
                'role' => UserRole::Customer,
                'status' => 'ACTIVE',
                'referred_by_associate_id' => $referredByAssociateId,
                'email_verified_at' => now(),
                'last_login_at' => now(),
            ]);

            $this->recordAudit(
                action: 'CUSTOMER_REGISTERED',
                entityType: User::class,
                entityId: $user->id,
                after: [
                    'email' => $normalizedEmail,
                    'mobile' => $normalizedMobile,
                    'referred_by_associate_id' => $referredByAssociateId,
                ],
                reason: 'Customer buyer portal registration',
            );

            Auth::login($user);
            request()->session()->regenerate();

            return $this->ok(
                "Welcome {$user->name}! Your Customer Portal account is ready.",
                ['user' => $user],
                201,
            );
        });
    }

    public function logout(): ServiceResult
    {
        $user = Auth::user();

        if ($user !== null) {
            $this->recordAudit(
                action: 'USER_LOGOUT',
                entityType: User::class,
                entityId: $user->id,
            );
        }

        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return $this->ok('You have been logged out safely.');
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
