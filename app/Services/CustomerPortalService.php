<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Booking;
use App\Models\CompanySettings;
use App\Models\LandingInquiry;
use App\Models\Lead;
use App\Models\Plot;
use App\Models\Project;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\ServiceResult;
use App\Traits\NormalizesContact;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class CustomerPortalService extends BaseService
{
    use NormalizesContact;

    /**
     * Build the Customer Portal payload: my plot bookings/payments + available plots for sale.
     *
     * @return array<string, mixed>
     */
    public function getDashboardPayload(User $customer, ?int $projectId = null, string $search = ''): array
    {
        $bookings = $this->getCustomerBookings($customer);

        $totalPurchaseValue = 0.0;
        $customer->loadMissing('referredByAssociate.user');
        $totalPaid = 0.0;
        $totalBalance = 0.0;

        foreach ($bookings as $booking) {
            if ($booking->cancelled_at !== null) {
                continue;
            }
            $net = $booking->netPayablePrice();
            $paid = (float) $booking->payments->sum('paid_amount');
            $totalPurchaseValue += $net;
            $totalPaid += $paid;
            $totalBalance += max(0.0, $net - $paid);
        }

        $plotQuery = Plot::query()
            ->with('project')
            ->where('status', PlotStatus::Available->value)
            ->where('is_subdivided_parent', false)
            ->whereHas('project', function ($query): void {
                $query->where('status', 'ACTIVE');
            });

        if ($projectId !== null && $projectId > 0) {
            $plotQuery->where('project_id', $projectId);
        }

        $trimmed = trim($search);
        if ($trimmed !== '') {
            $plotQuery->where(function ($query) use ($trimmed): void {
                $query->where('plot_number', 'like', "%{$trimmed}%")
                    ->orWhere('facing', 'like', "%{$trimmed}%")
                    ->orWhere('block_sector', 'like', "%{$trimmed}%")
                    ->orWhereHas('project', function ($pQuery) use ($trimmed): void {
                        $pQuery->where('name', 'like', "%{$trimmed}%")
                            ->orWhere('location', 'like', "%{$trimmed}%");
                    });
            });
        }

        $availablePlots = $plotQuery
            ->orderBy('project_id')
            ->orderBy('plot_number')
            ->get();

        $projects = Project::query()
            ->where('status', 'ACTIVE')
            ->orderBy('name')
            ->get(['id', 'name', 'location']);

        $tickets = SupportTicket::query()
            ->with('resolver')
            ->where('user_id', $customer->id)
            ->latest()
            ->get();

        $normalizedCustMobile = $this->normalizeMobile((string) $customer->mobile) ?? (string) $customer->mobile;
        $myPlotInquiries = LandingInquiry::query()
            ->where('inquiry_type', 'PLOT_CALLBACK')
            ->where(function ($q) use ($normalizedCustMobile, $customer): void {
                $q->where('normalized_mobile', $normalizedCustMobile)
                    ->orWhere('notes', 'like', "%({$customer->email})%");
            })
            ->latest()
            ->get();

        return [
            'customer' => $customer,
            'bookings' => $bookings,
            'summary' => [
                'bookings_count' => $bookings->whereNull('cancelled_at')->count(),
                'total_purchase_value' => round($totalPurchaseValue, 2),
                'total_paid' => round($totalPaid, 2),
                'total_balance' => round($totalBalance, 2),
                'available_plots_count' => $availablePlots->count(),
            ],
            'availablePlots' => $availablePlots,
            'myPlotInquiries' => $myPlotInquiries,
            'projects' => $projects,
            'tickets' => $tickets,
            'projectFilter' => $projectId,
            'search' => $search,
            'settings' => CompanySettings::query()->latest('policy_version')->first(),
        ];
    }

    /**
     * Authorize and return booking + itemized receipts for the customer's printable invoice.
     *
     * @return array<string, mixed>
     */
    public function getAuthorizedBookingInvoice(User $customer, Booking $booking): array
    {
        if (! $customer->hasRole(UserRole::Customer)) {
            throw new UnauthorizedActionException('Only customers can access buyer invoices here.');
        }

        $booking->load([
            'lead',
            'plot.project',
            'plot.block',
            'plot.plcCharge',
            'payments' => fn ($q) => $q->orderBy('installment_no'),
            'payments.verifier',
            'seller.user',
        ]);

        if (! $this->customerOwnsLead($customer, $booking->lead)) {
            throw new UnauthorizedActionException('You do not have permission to view another buyer\'s invoice.');
        }

        return [
            'customer' => $customer,
            'booking' => $booking,
            'settings' => CompanySettings::query()->latest('policy_version')->first(),
        ];
    }

    /**
     * Submit a plot visit / booking callback request on an available plot from the Customer Portal.
     */
    public function requestPlotCallback(User $customer, Plot $plot, ?string $notes = null): ServiceResult
    {
        if (! $customer->hasRole(UserRole::Customer)) {
            throw new UnauthorizedActionException('Only registered customers can request a plot callback here.');
        }

        if ($plot->status !== PlotStatus::Available || $plot->is_subdivided_parent) {
            throw new BusinessRuleException('This plot is no longer open for new booking inquiries.', 'PLOT_NOT_AVAILABLE');
        }

        $plot->loadMissing('project');

        $normalizedMobile = $this->normalizeMobile((string) $customer->mobile) ?? (string) $customer->mobile;
        $projectLabel = $plot->project?->name ?? 'Plotted Project';
        $areaLabel = $plot->project?->location ?? $projectLabel;

        $inquiry = LandingInquiry::query()->create([
            'full_name' => $customer->name,
            'mobile' => (string) $customer->mobile,
            'normalized_mobile' => $normalizedMobile,
            'preferred_area' => mb_substr($areaLabel, 0, 120),
            'plot_dimension' => mb_substr("{$plot->plot_number} • {$plot->area} {$plot->unit}", 0, 120),
            'inquiry_type' => 'PLOT_CALLBACK',
            'status' => 'NEW',
            'notes' => trim("Customer Portal Inquiry ({$customer->email}) for {$projectLabel} — Plot {$plot->plot_number}. ".($notes ?? '')),
        ]);

        $this->recordAudit(
            action: 'CUSTOMER_PLOT_INQUIRY',
            entityType: LandingInquiry::class,
            entityId: $inquiry->id,
            after: [
                'plot_id' => $plot->id,
                'plot_number' => $plot->plot_number,
                'customer_id' => $customer->id,
            ],
            reason: 'Customer requested booking / visit callback on available plot',
        );

        return $this->ok("Callback request sent for Plot {$plot->plot_number} ({$projectLabel}). Our advisory team will contact you shortly.", $inquiry, 201);
    }

    /**
     * Update a customer's personal profile, address, optional password, and profile photo.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(User $customer, array $data, ?UploadedFile $photoFile = null): ServiceResult
    {
        if (! $customer->hasRole(UserRole::Customer)) {
            throw new UnauthorizedActionException('Only customer buyer accounts can update this profile.');
        }

        return $this->runInTransaction(function () use ($customer, $data, $photoFile): ServiceResult {
            $locked = User::query()->lockForUpdate()->findOrFail($customer->id);
            if ($locked->is_profile_locked) {
                throw new BusinessRuleException('Your profile is verified and locked by Admin. Please raise a Helpdesk Ticket if you need any correction.', 'PROFILE_LOCKED', 423);
            }
            $before = $locked->only(['name', 'email', 'mobile', 'city', 'address', 'profile_photo_path']);

            $normalizedMobile = $this->normalizeMobile((string) $data['mobile']);
            $normalizedEmail = $this->normalizeEmail((string) $data['email']);

            if ($normalizedMobile === null || strlen($normalizedMobile) !== 10) {
                throw new BusinessRuleException('Please enter a valid 10-digit Indian mobile number.', 'INVALID_MOBILE');
            }

            if ($normalizedEmail === null) {
                throw new BusinessRuleException('Please enter a valid email address.', 'INVALID_EMAIL');
            }

            if (User::query()->where('mobile', $normalizedMobile)->where('id', '!=', $locked->id)->exists()) {
                throw new BusinessRuleException('This mobile number is already registered with another account.', 'DUPLICATE_MOBILE');
            }

            if (User::query()->where('email', $normalizedEmail)->where('id', '!=', $locked->id)->exists()) {
                throw new BusinessRuleException('This email address is already registered with another account.', 'DUPLICATE_EMAIL');
            }

            $photoPath = $locked->profile_photo_path;

            if (! empty($data['remove_photo']) && $photoPath !== null) {
                Storage::disk('local')->delete($photoPath);
                $photoPath = null;
            }

            if ($photoFile !== null) {
                if ($photoPath !== null) {
                    Storage::disk('local')->delete($photoPath);
                }
                $photoPath = Storage::disk('local')->putFile("avatars/{$locked->id}", $photoFile);
            }

            $updates = [
                'name' => trim((string) $data['name']),
                'father_husband_name' => isset($data['father_husband_name']) ? trim((string) $data['father_husband_name']) : $locked->father_husband_name,
                'gender' => $data['gender'] ?? $locked->gender,
                'mobile' => $normalizedMobile,
                'email' => $normalizedEmail,
                'country' => isset($data['country']) ? trim((string) $data['country']) : $locked->country,
                'state' => isset($data['state']) ? trim((string) $data['state']) : $locked->state,
                'district' => isset($data['district']) ? trim((string) $data['district']) : $locked->district,
                'city' => isset($data['city']) ? trim((string) $data['city']) : null,
                'landmark' => isset($data['landmark']) ? trim((string) $data['landmark']) : $locked->landmark,
                'pincode' => isset($data['pincode']) ? trim((string) $data['pincode']) : $locked->pincode,
                'address' => isset($data['address']) ? trim((string) $data['address']) : null,
                'date_of_birth' => $data['date_of_birth'] ?? $locked->date_of_birth,
                'pan_number' => ! empty($data['pan_number']) ? strtoupper(trim((string) $data['pan_number'])) : $locked->pan_number,
                'nominee_name' => isset($data['nominee_name']) ? trim((string) $data['nominee_name']) : $locked->nominee_name,
                'nominee_relation' => isset($data['nominee_relation']) ? trim((string) $data['nominee_relation']) : $locked->nominee_relation,
                'profile_photo_path' => $photoPath,
            ];

            if (! empty($data['new_password'])) {
                if (empty($data['current_password']) || ! Hash::check((string) $data['current_password'], (string) $locked->password)) {
                    throw new BusinessRuleException('Current password does not match your account password.', 'INVALID_CURRENT_PASSWORD');
                }
                $updates['password'] = (string) $data['new_password'];
            }

            $locked->update($updates);

            $this->recordAudit(
                action: 'CUSTOMER_PROFILE_UPDATED',
                entityType: User::class,
                entityId: $locked->id,
                before: $before,
                after: $locked->fresh()->only(['name', 'email', 'mobile', 'city', 'address', 'profile_photo_path']),
                reason: 'Customer updated self profile & photo',
            );

            return $this->ok('Your profile has been updated.', $locked->fresh());
        });
    }

    /**
     * Raise a helpdesk support ticket from the Customer Buyer Portal.
     *
     * @param  array{category: string, subject: string, message: string}  $data
     */
    public function raiseSupportTicket(User $customer, array $data): ServiceResult
    {
        if (! $customer->hasRole(UserRole::Customer)) {
            throw new UnauthorizedActionException('Only customer accounts can submit buyer support tickets.');
        }

        return $this->runInTransaction(function () use ($customer, $data): ServiceResult {
            $ticketNumber = 'TKT-'.now()->format('ymd').'-'.strtoupper(substr(uniqid(), -4));

            $ticket = SupportTicket::query()->create([
                'ticket_number' => $ticketNumber,
                'associate_id' => null,
                'user_id' => $customer->id,
                'category' => strtoupper(trim((string) ($data['category'] ?? 'GENERAL'))),
                'subject' => trim((string) $data['subject']),
                'message' => trim((string) $data['message']),
                'status' => 'OPEN',
            ]);

            $this->recordAudit(
                action: 'CUSTOMER_SUPPORT_TICKET_OPENED',
                entityType: SupportTicket::class,
                entityId: $ticket->id,
                after: $ticket->only(['ticket_number', 'user_id', 'category', 'subject']),
                reason: "Customer {$customer->email} opened helpdesk ticket",
            );

            return $this->ok("Support ticket {$ticketNumber} submitted. Our team will respond shortly.", $ticket, 201);
        });
    }

    /**
     * @return Collection<int, Booking>
     */
    private function getCustomerBookings(User $customer): Collection
    {
        $normalizedMobile = $this->normalizeMobile((string) $customer->mobile);
        $normalizedEmail = $this->normalizeEmail((string) $customer->email);

        if ($normalizedMobile === null && $normalizedEmail === null) {
            return new Collection;
        }

        $leadIds = Lead::query()
            ->where(function ($query) use ($normalizedMobile, $normalizedEmail): void {
                if ($normalizedMobile !== null) {
                    $query->where('normalized_mobile', $normalizedMobile);
                }
                if ($normalizedEmail !== null) {
                    if ($normalizedMobile !== null) {
                        $query->orWhere('normalized_email', $normalizedEmail);
                    } else {
                        $query->where('normalized_email', $normalizedEmail);
                    }
                }
            })
            ->pluck('id');

        if ($leadIds->isEmpty()) {
            return new Collection;
        }

        return Booking::query()
            ->with(['lead', 'plot.project', 'payments', 'seller.user'])
            ->whereIn('customer_lead_id', $leadIds)
            ->latest()
            ->get();
    }

    private function customerOwnsLead(User $customer, ?Lead $lead): bool
    {
        if ($lead === null) {
            return false;
        }

        $custMobile = $this->normalizeMobile((string) $customer->mobile);
        $custEmail = $this->normalizeEmail((string) $customer->email);

        if ($custMobile !== null && $lead->normalized_mobile === $custMobile) {
            return true;
        }

        return $custEmail !== null && $lead->normalized_email === $custEmail;
    }
}
