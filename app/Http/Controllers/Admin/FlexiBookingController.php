<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\CommissionStatus;
use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Associate;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Models\Lead;
use App\Models\PlcCharge;
use App\Models\Plot;
use App\Models\Project;
use App\Models\ProjectBlock;
use App\Models\SalePayment;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\SaleEligibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FlexiBookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly PaymentService $paymentService,
    ) {}

    public function create(): View
    {
        ProjectBlock::relinkOrphanPlots();

        $projects = Project::query()
            ->with([
                'blocks',
                'plots' => fn ($q) => $q
                    ->with('plcCharge')
                    ->where('status', PlotStatus::Available->value)
                    ->where('is_subdivided_parent', false)
                    ->orderBy('plot_number'),
            ])
            ->orderBy('name')
            ->get();

        $leads = Lead::query()
            ->whereNotIn('status', ['CLOSED', 'DUPLICATE_PENDING'])
            ->orderByDesc('id')
            ->get();

        $associates = Associate::query()
            ->with('user')
            ->where('status', 'ACTIVE')
            ->orderBy('associate_code')
            ->get();

        $plcs = PlcCharge::query()->where('is_active', true)->orderBy('name')->get();

        $settings = CompanySettings::query()->latest('policy_version')->first();
        $companyBanks = $settings?->resolvedBankLabels() ?? [];

        return view('admin.bookings.new', [
            'projects' => $projects,
            'leads' => $leads,
            'associates' => $associates,
            'defaultCommissionRate' => (float) ($settings?->default_commission_rate ?? 5.0),
            'plcs' => $plcs,
            'plans' => ['Flexi Plan (30/70)', 'Full Payment Plan', '12-Month Installment Plan', '24-Month Installment Plan', 'Down Payment Plan'],
            'paymentModes' => ['BANK_TRANSFER', 'UPI', 'CHEQUE', 'CASH', 'RTGS_NEFT'],
            'banks' => $companyBanks,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_date' => ['required', 'date'],
            'customer_lead_id' => ['nullable', 'integer', 'exists:leads,id'],
            'customer_name' => ['required', 'string', 'max:150'],
            'mobile' => ['required', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:150'],
            'seller_associate_id' => ['required', 'integer', 'exists:associates,id'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'plot_id' => ['required', 'integer', 'exists:plots,id'],
            'plan_name' => ['nullable', 'string', 'max:120'],
            'rate_per_sqft' => ['required', 'numeric', 'min:0'],
            'plc_name' => ['nullable', 'string', 'max:120'],
            'plc_rate' => ['nullable', 'numeric', 'min:0'],
            'plc_charges' => ['nullable', 'numeric', 'min:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', 'in:PERCENTAGE,FLAT'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['required', 'numeric', 'min:1'],
            'booking_amount' => ['required', 'numeric', 'min:0'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'nominee_name' => ['nullable', 'string', 'max:150'],
            'nominee_relationship' => ['nullable', 'string', 'max:80'],
            'payment_mode' => ['required', 'string', 'max:40'],
            'payment_date' => ['required', 'date'],
            'transaction_id' => ['nullable', 'string', 'max:120'],
            'bank_name' => ['nullable', 'string', 'max:120'],
        ]);

        $seller = Associate::query()->findOrFail($validated['seller_associate_id']);

        $leadId = $validated['customer_lead_id'] ?? null;
        $createdCustomerNote = '';
        if ($leadId === null) {
            $normalizedMobile = preg_replace('/\D+/', '', $validated['mobile']) ?? $validated['mobile'];
            $normalizedEmail = ! empty($validated['email']) ? strtolower(trim((string) $validated['email'])) : null;

            $lead = Lead::query()->create([
                'lead_code' => 'LD-'.strtoupper(Str::random(7)),
                'name' => trim($validated['customer_name']),
                'mobile' => trim($validated['mobile']),
                'normalized_mobile' => $normalizedMobile,
                'email' => $validated['email'] ?? null,
                'normalized_email' => $normalizedEmail,
                'project_id' => $validated['project_id'],
                'associate_id' => $validated['seller_associate_id'],
                'source' => 'ADMIN_FLEXI_BOOKING',
                'status' => 'BOOKED',
            ]);
            $leadId = $lead->id;

            $existingUser = User::query()
                ->where('mobile', $normalizedMobile)
                ->when($normalizedEmail !== null, fn ($q) => $q->orWhere('email', $normalizedEmail))
                ->first();

            if ($existingUser === null && $normalizedMobile !== '') {
                $customerEmail = $normalizedEmail;
                if ($customerEmail === null) {
                    $candidateEmail = 'cust-'.$normalizedMobile.'@customer.local';
                    $customerEmail = User::query()->where('email', $candidateEmail)->exists()
                        ? 'cust-'.$normalizedMobile.'-'.strtolower(Str::random(4)).'@customer.local'
                        : $candidateEmail;
                }

                $generatedPassword = 'RE@'.random_int(100000, 999999);
                User::query()->create([
                    'name' => trim($validated['customer_name']),
                    'email' => $customerEmail,
                    'mobile' => $normalizedMobile,
                    'password' => $generatedPassword,
                    'role' => UserRole::Customer,
                    'status' => 'ACTIVE',
                    'email_verified_at' => now(),
                    'referred_by_associate_id' => $seller->id,
                    'nominee_name' => $validated['nominee_name'] ?? null,
                    'nominee_relation' => $validated['nominee_relationship'] ?? null,
                ]);

                $createdCustomerNote = " Customer account created (Mobile: {$normalizedMobile}, Password: {$generatedPassword}).";
            }
        }

        $plot = Plot::query()->findOrFail($validated['plot_id']);
        $plotAmount = round((float) $plot->area * (float) $validated['rate_per_sqft'], 2);
        $plcCharges = (float) ($validated['plc_charges'] ?? 0);
        $otherCharges = (float) ($validated['other_charges'] ?? 0);
        $grossTotal = round($plotAmount + $plcCharges + $otherCharges, 2);

        $discountType = $validated['discount_type'] ?? 'PERCENTAGE';
        $discountBase = $plotAmount > 0 ? $plotAmount : $grossTotal;
        if (array_key_exists('discount_value', $validated) && $validated['discount_value'] !== null) {
            $discountValue = (float) $validated['discount_value'];
            if ($discountType === 'PERCENTAGE') {
                if ($discountValue > 100) {
                    return back()->withInput()->withErrors(['discount_value' => 'Discount percentage cannot exceed 100%.']);
                }
                $discountAmount = round($discountBase * ($discountValue / 100), 2);
            } else {
                $discountAmount = round($discountValue, 2);
            }
        } else {
            $discountValue = (float) ($validated['discount_amount'] ?? 0);
            $discountType = 'FLAT';
            $discountAmount = round($discountValue, 2);
        }

        if ($grossTotal <= 0) {
            $grossTotal = round((float) $validated['total_amount'] + $discountAmount, 2);
            $discountBase = $grossTotal;
        }
        if ($discountAmount > $discountBase) {
            return back()->withInput()->withErrors(['discount_value' => 'Discount cannot exceed plot amount (₹'.number_format($discountBase, 2).').']);
        }
        $totalAmount = round(max(0.0, $grossTotal - $discountAmount), 2);

        $paidAmount = (float) ($validated['paid_amount'] ?? 0);
        $tokenAmount = (float) ($validated['booking_amount'] ?? $paidAmount);

        $result = $this->bookingService->createBooking($request->user(), [
            'plot_id' => $plot->id,
            'customer_lead_id' => $leadId,
            'seller_associate_id' => $validated['seller_associate_id'],
            'commission_rate' => $validated['commission_rate'] ?? null,
            'agreed_price' => $grossTotal,
            'discount_amount' => $discountAmount,
            'token_amount' => $paidAmount > 0 ? $paidAmount : 0,
            'payment_terms' => $validated['plan_name'] ?? 'Standard Plan',
            'payment_mode' => $validated['payment_mode'],
            'bank_name' => $validated['bank_name'] ?? null,
            'bank_reference' => $validated['transaction_id'] ?? null,
            'require_verification' => true,
        ]);

        if (! $result->success) {
            return back()->withInput()->withErrors(['plot_id' => $result->message]);
        }

        /** @var Booking $booking */
        $booking = $result->data;
        $booking->update([
            'token_amount' => $tokenAmount,
            'payment_terms' => [
                'plan_name' => $validated['plan_name'] ?? 'Standard Plan',
                'booking_date' => $validated['booking_date'],
                'rate_per_sqft' => (float) $validated['rate_per_sqft'],
                'plot_amount' => $plotAmount,
                'plc_name' => $validated['plc_name'] ?? null,
                'plc_rate' => (float) ($validated['plc_rate'] ?? 0),
                'plc_charges' => $plcCharges,
                'other_charges' => $otherCharges,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_amount' => $discountAmount,
                'gross_amount' => $grossTotal,
                'total_amount' => $totalAmount,
                'booking_amount' => $tokenAmount,
                'nominee_name' => $validated['nominee_name'] ?? null,
                'nominee_relationship' => $validated['nominee_relationship'] ?? null,
                'payment_mode' => $validated['payment_mode'],
                'payment_date' => $validated['payment_date'],
                'transaction_id' => $validated['transaction_id'] ?? null,
                'bank_name' => $validated['bank_name'] ?? null,
            ],
        ]);

        if ($paidAmount > 0) {
            $firstPayment = $booking->payments()->orderBy('installment_no')->first();
            if ($firstPayment !== null) {
                $firstPayment->update([
                    'payment_mode' => $validated['payment_mode'],
                    'bank_name' => ($validated['bank_name'] ?? null) ?: $firstPayment->bank_name,
                    'bank_reference' => ($validated['transaction_id'] ?? null) ?: $firstPayment->bank_reference,
                    'paid_at' => $validated['payment_date'],
                ]);
            }
        }

        $pendingNote = $paidAmount > 0
            ? ' Initial payment (₹'.number_format($paidAmount, 2).') is PENDING Super Admin verification in Booking & Registry before commission & paid balance update.'
            : '';

        $redirectUrl = $request->user()?->canAccess('sub.bookings.ledger')
            ? route('admin.bookings.ledger', ['booking_id' => $booking->booking_number])
            : ($request->user()?->canAccess('sub.bookings.report')
                ? route('admin.bookings.report', ['booking_id' => $booking->booking_number])
                : route('admin.bookings.new'));

        return redirect()
            ->to($redirectUrl)
            ->with('status', 'Booking '.$booking->booking_number.' created successfully.'.$pendingNote.$createdCustomerNote);
    }

    public function edit(Booking $booking): View|RedirectResponse
    {
        if ($booking->cancelled_at !== null) {
            return redirect()
                ->route('admin.bookings.ledger', ['booking_id' => $booking->booking_number])
                ->withErrors(['booking' => 'Cancelled booking cannot be edited.']);
        }

        ProjectBlock::relinkOrphanPlots();

        $booking->load(['plot.project', 'plot.block', 'plot.plcCharge', 'lead', 'seller.user', 'payments' => fn ($q) => $q->orderBy('installment_no')]);

        $projects = Project::query()
            ->with([
                'blocks',
                'plots' => fn ($q) => $q
                    ->with('plcCharge')
                    ->where('is_subdivided_parent', false)
                    ->where(function ($sub) use ($booking): void {
                        $sub->where('status', PlotStatus::Available->value)
                            ->orWhere('id', $booking->plot_id);
                    })
                    ->orderBy('plot_number'),
            ])
            ->orderBy('name')
            ->get();

        $leads = Lead::query()
            ->whereNotIn('status', ['CLOSED', 'DUPLICATE_PENDING'])
            ->orderByDesc('id')
            ->get();

        $associates = Associate::query()
            ->with('user')
            ->where('status', 'ACTIVE')
            ->orderBy('associate_code')
            ->get();

        $plcs = PlcCharge::query()->where('is_active', true)->orderBy('name')->get();
        $settings = CompanySettings::query()->latest('policy_version')->first();
        $companyBanks = $settings?->resolvedBankLabels() ?? [];
        $firstPayment = $booking->payments->first();

        return view('admin.bookings.edit', [
            'booking' => $booking,
            'projects' => $projects,
            'leads' => $leads,
            'associates' => $associates,
            'defaultCommissionRate' => (float) ($settings?->default_commission_rate ?? 5.0),
            'plcs' => $plcs,
            'paymentModes' => ['BANK_TRANSFER', 'UPI', 'CHEQUE', 'CASH', 'RTGS_NEFT'],
            'banks' => $companyBanks,
            'firstPayment' => $firstPayment,
            'totalInstallments' => $booking->payments->count(),
        ]);
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->cancelled_at !== null) {
            return redirect()
                ->route('admin.bookings.ledger', ['booking_id' => $booking->booking_number])
                ->withErrors(['booking' => 'Cancelled booking cannot be edited.']);
        }

        $validated = $request->validate([
            'booking_date' => ['required', 'date'],
            'customer_lead_id' => ['nullable', 'integer', 'exists:leads,id'],
            'customer_name' => ['required', 'string', 'max:150'],
            'mobile' => ['required', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:150'],
            'seller_associate_id' => ['required', 'integer', 'exists:associates,id'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'plot_id' => ['nullable', 'integer', 'exists:plots,id'],
            'plan_name' => ['nullable', 'string', 'max:120'],
            'rate_per_sqft' => ['required', 'numeric', 'min:0'],
            'plc_name' => ['nullable', 'string', 'max:120'],
            'plc_rate' => ['nullable', 'numeric', 'min:0'],
            'plc_charges' => ['nullable', 'numeric', 'min:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', 'in:PERCENTAGE,FLAT'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['required', 'numeric', 'min:1'],
            'booking_amount' => ['required', 'numeric', 'min:0'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'nominee_name' => ['nullable', 'string', 'max:150'],
            'nominee_relationship' => ['nullable', 'string', 'max:80'],
            'payment_mode' => ['nullable', 'string', 'max:40'],
            'payment_date' => ['nullable', 'date'],
            'transaction_id' => ['nullable', 'string', 'max:120'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $seller = Associate::query()->findOrFail($validated['seller_associate_id']);

        $booking->load(['plot', 'lead', 'payments' => fn ($q) => $q->orderBy('installment_no')]);

        $targetPlot = $booking->plot;
        $newPlotId = isset($validated['plot_id']) ? (int) $validated['plot_id'] : (int) $booking->plot_id;
        if ($newPlotId !== (int) $booking->plot_id) {
            $candidatePlot = Plot::query()->findOrFail($newPlotId);
            if ($candidatePlot->status !== PlotStatus::Available || $candidatePlot->is_subdivided_parent) {
                return back()->withInput()->withErrors(['plot_id' => 'Selected plot is not available for booking.']);
            }
            $targetPlot = $candidatePlot;
        }

        $plotArea = (float) ($targetPlot?->area ?? 0);
        $plotAmount = $plotArea > 0
            ? round($plotArea * (float) $validated['rate_per_sqft'], 2)
            : round((float) $booking->agreed_price - (float) ($validated['plc_charges'] ?? 0) - (float) ($validated['other_charges'] ?? 0), 2);
        $plcCharges = (float) ($validated['plc_charges'] ?? 0);
        $otherCharges = (float) ($validated['other_charges'] ?? 0);
        $grossTotal = round($plotAmount + $plcCharges + $otherCharges, 2);

        $discountType = $validated['discount_type'] ?? 'PERCENTAGE';
        $discountBase = $plotAmount > 0 ? $plotAmount : $grossTotal;
        if (array_key_exists('discount_value', $validated) && $validated['discount_value'] !== null) {
            $discountValue = (float) $validated['discount_value'];
            if ($discountType === 'PERCENTAGE') {
                if ($discountValue > 100) {
                    return back()->withInput()->withErrors(['discount_value' => 'Discount percentage cannot exceed 100%.']);
                }
                $discountAmount = round($discountBase * ($discountValue / 100), 2);
            } else {
                $discountAmount = round($discountValue, 2);
            }
        } else {
            $discountValue = (float) ($validated['discount_amount'] ?? 0);
            $discountType = 'FLAT';
            $discountAmount = round($discountValue, 2);
        }

        if ($grossTotal <= 0) {
            $grossTotal = round((float) $validated['total_amount'] + $discountAmount, 2);
            $discountBase = $grossTotal;
        }
        if ($discountAmount > $discountBase) {
            return back()->withInput()->withErrors(['discount_value' => 'Discount cannot exceed plot amount (₹'.number_format($discountBase, 2).').']);
        }
        $totalAmount = round(max(0.0, $grossTotal - $discountAmount), 2);

        $firstPayment = $booking->payments->first();
        $paidAmountInput = array_key_exists('paid_amount', $validated) && $validated['paid_amount'] !== null
            ? round((float) $validated['paid_amount'], 2)
            : ($firstPayment ? round((float) $firstPayment->paid_amount, 2) : 0.0);

        if ($firstPayment !== null && $paidAmountInput < (float) $firstPayment->paid_amount - 0.01) {
            $hasPaidCommission = CommissionLedger::query()
                ->where('booking_id', $booking->id)
                ->where('status', CommissionStatus::Paid->value)
                ->exists();
            if ($hasPaidCommission) {
                return back()->withInput()->withErrors([
                    'paid_amount' => 'Cannot reduce Paid Amount because commission payout has already been marked PAID for this booking.',
                ]);
            }
        }

        $oldValues = [
            'plot_id' => $booking->plot_id,
            'agreed_price' => (float) $booking->agreed_price,
            'discount_amount' => (float) $booking->discount_amount,
            'token_amount' => (float) $booking->token_amount,
            'seller_associate_id' => $booking->seller_associate_id,
            'first_paid_amount' => $firstPayment ? (float) $firstPayment->paid_amount : 0.0,
        ];

        $existingTerms = is_array($booking->payment_terms) ? $booking->payment_terms : [];
        $tokenAmount = (float) ($validated['booking_amount'] ?? $booking->token_amount ?? 0);
        $paymentMode = ($validated['payment_mode'] ?? null) ?: ($existingTerms['payment_mode'] ?? ($firstPayment?->payment_mode ?? 'CASH'));
        $paymentDate = ($validated['payment_date'] ?? null) ?: ($existingTerms['payment_date'] ?? ($firstPayment?->paid_at?->toDateString() ?? now()->toDateString()));
        $transactionId = array_key_exists('transaction_id', $validated) ? ($validated['transaction_id'] ?? null) : ($existingTerms['transaction_id'] ?? $firstPayment?->bank_reference);
        $bankName = array_key_exists('bank_name', $validated) ? ($validated['bank_name'] ?? null) : ($existingTerms['bank_name'] ?? null);

        DB::transaction(function () use (
            $request,
            $booking,
            $validated,
            $targetPlot,
            $newPlotId,
            $plotAmount,
            $plcCharges,
            $otherCharges,
            $discountType,
            $discountValue,
            $discountAmount,
            $grossTotal,
            $totalAmount,
            $tokenAmount,
            $paymentMode,
            $paymentDate,
            $transactionId,
            $bankName,
            $firstPayment,
            $paidAmountInput,
            $existingTerms,
            $oldValues
        ): void {
            if ($newPlotId !== (int) $booking->plot_id && $targetPlot !== null) {
                $oldPlot = $booking->plot;
                if ($oldPlot !== null) {
                    $oldPlot->update(['status' => PlotStatus::Available]);
                }
                $booking->update([
                    'plot_id' => $targetPlot->id,
                    'active_plot_id' => $targetPlot->id,
                ]);
            }

            $leadId = ! empty($validated['customer_lead_id']) ? (int) $validated['customer_lead_id'] : $booking->customer_lead_id;
            $updatedRate = isset($validated['commission_rate']) && $validated['commission_rate'] !== ''
                ? round((float) $validated['commission_rate'], 2)
                : $booking->commission_rate;

            $booking->update([
                'customer_lead_id' => $leadId,
                'seller_associate_id' => $validated['seller_associate_id'],
                'commission_rate' => $updatedRate,
                'agreed_price' => $grossTotal,
                'discount_amount' => $discountAmount,
                'token_amount' => $tokenAmount,
                'payment_terms' => array_merge($existingTerms, [
                    'plan_name' => $validated['plan_name'] ?? ($existingTerms['plan_name'] ?? 'Standard Plan'),
                    'booking_date' => $validated['booking_date'],
                    'rate_per_sqft' => (float) $validated['rate_per_sqft'],
                    'plot_amount' => $plotAmount,
                    'plc_name' => $validated['plc_name'] ?? null,
                    'plc_rate' => (float) ($validated['plc_rate'] ?? 0),
                    'plc_charges' => $plcCharges,
                    'other_charges' => $otherCharges,
                    'discount_type' => $discountType,
                    'discount_value' => $discountValue,
                    'discount_amount' => $discountAmount,
                    'gross_amount' => $grossTotal,
                    'total_amount' => $totalAmount,
                    'booking_amount' => $tokenAmount,
                    'nominee_name' => $validated['nominee_name'] ?? null,
                    'nominee_relationship' => $validated['nominee_relationship'] ?? null,
                    'payment_mode' => $paymentMode,
                    'payment_date' => $paymentDate,
                    'transaction_id' => $transactionId,
                    'bank_name' => $bankName,
                ]),
            ]);

            $targetLead = $leadId ? Lead::query()->find($leadId) : $booking->lead;
            if ($targetLead !== null) {
                $normalizedMobile = preg_replace('/\D+/', '', $validated['mobile']) ?? $validated['mobile'];
                $targetLead->update([
                    'name' => trim($validated['customer_name']),
                    'mobile' => trim($validated['mobile']),
                    'normalized_mobile' => $normalizedMobile,
                    'email' => $validated['email'] ?? null,
                    'normalized_email' => isset($validated['email']) ? strtolower(trim($validated['email'])) : null,
                    'project_id' => $targetPlot?->project_id ?? $targetLead->project_id,
                    'associate_id' => $validated['seller_associate_id'],
                ]);
            }

            $paidAmountChanged = false;
            if ($firstPayment !== null) {
                $paidAmountChanged = abs($paidAmountInput - (float) $firstPayment->paid_amount) > 0.01;
                $firstPayment->update([
                    'due_amount' => $paidAmountInput,
                    'paid_amount' => $paidAmountInput,
                    'payment_mode' => $paymentMode,
                    'bank_name' => $bankName ?: $firstPayment->bank_name,
                    'bank_reference' => $transactionId ?: $firstPayment->bank_reference,
                    'paid_at' => $paymentDate,
                ]);
            } elseif ($paidAmountInput > 0) {
                $paidAmountChanged = true;
                $this->paymentService->recordPayment($request->user(), $booking, [
                    'paid_amount' => $paidAmountInput,
                    'payment_mode' => $paymentMode,
                    'bank_name' => $bankName,
                    'bank_reference' => $transactionId,
                    'paid_at' => $paymentDate,
                ]);
            }

            $booking->refresh();
            $totalPaid = $booking->totalPaidAmount();
            $verifiedPaid = $booking->totalVerifiedPaidAmount();
            $netPayable = $booking->netPayablePrice();

            if ($verifiedPaid >= $netPayable && $netPayable > 0 && $booking->registry_status === 'VERIFIED' && $booking->sale_verified_at !== null) {
                $targetStatus = PlotStatus::SoldRegistered;
            } elseif ($totalPaid >= $netPayable && $netPayable > 0) {
                $targetStatus = PlotStatus::FullyPaid;
            } elseif ($totalPaid > 0) {
                $targetStatus = PlotStatus::PartiallyPaid;
            } else {
                $targetStatus = PlotStatus::Booked;
            }

            $booking->update(['status' => $targetStatus]);
            if ($targetPlot !== null) {
                $targetPlot->update(['status' => $targetStatus]);
            }

            // Keep commission intact & synchronized if paid amount changed
            if ($paidAmountChanged) {
                if ($firstPayment !== null && $paidAmountInput < (float) $oldValues['first_paid_amount'] - 0.01) {
                    CommissionLedger::query()
                        ->where('booking_id', $booking->id)
                        ->where('status', '!=', CommissionStatus::Paid->value)
                        ->update([
                            'status' => CommissionStatus::Reversed->value,
                            'decision_reason' => 'Reversed & recalculated after booking edit: '.$validated['reason'],
                        ]);
                }
                app(SaleEligibilityService::class)->evaluate($booking);
            } elseif ($totalPaid > 0) {
                app(SaleEligibilityService::class)->evaluate($booking);
            }
        });

        AuditLog::query()->create([
            'actor_id' => $request->user()->id,
            'action' => 'BOOKING_EDITED',
            'entity_type' => Booking::class,
            'entity_id' => $booking->id,
            'before_state' => $oldValues,
            'after_state' => [
                'plot_id' => $newPlotId,
                'agreed_price' => $grossTotal,
                'discount_amount' => $discountAmount,
                'token_amount' => $tokenAmount,
                'paid_amount' => $paidAmountInput,
                'seller_associate_id' => $validated['seller_associate_id'],
            ],
            'reason' => $validated['reason'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('admin.bookings.ledger', ['booking_id' => $booking->booking_number])
            ->with('status', 'Booking '.$booking->booking_number.' updated successfully.');
    }

    public function report(Request $request): View|StreamedResponse
    {
        $projects = Project::query()->with('blocks')->orderBy('name')->get();

        $fromDate = $request->string('from_date')->toString();
        $toDate = $request->string('to_date')->toString();
        $bookingId = trim($request->string('booking_id')->toString());
        $customerId = trim($request->string('customer_id')->toString());
        $userName = trim($request->string('user_name')->toString());
        $sponsorId = trim($request->string('sponsor_id')->toString());
        $projectId = $request->integer('project_id');
        $blockId = $request->integer('project_block_id');
        $plotNo = trim($request->string('plot_no')->toString());

        ProjectBlock::relinkOrphanPlots($projectId > 0 ? $projectId : null);

        $query = Booking::query()
            ->with(['lead', 'plot.project', 'plot.block', 'seller.user', 'payments'])
            ->when($fromDate !== '', fn ($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate !== '', fn ($q) => $q->whereDate('created_at', '<=', $toDate))
            ->when($bookingId !== '', fn ($q) => $q->where('booking_number', 'like', '%'.$bookingId.'%'))
            ->when($customerId !== '', fn ($q) => $q->whereHas('lead', function ($lq) use ($customerId): void {
                $lq->where('id', $customerId)
                    ->orWhere('name', 'like', '%'.$customerId.'%')
                    ->orWhere('mobile', 'like', '%'.$customerId.'%')
                    ->orWhere('email', 'like', '%'.$customerId.'%');
            }))
            ->when($userName !== '', fn ($q) => $q->whereHas('lead', fn ($lq) => $lq->where('name', 'like', '%'.$userName.'%')))
            ->when($sponsorId !== '', fn ($q) => $q->whereHas('seller', fn ($sq) => $sq->where('associate_code', 'like', '%'.$sponsorId.'%')))
            ->when($projectId > 0, fn ($q) => $q->whereHas('plot', fn ($pq) => $pq->where('project_id', $projectId)))
            ->when($blockId > 0, fn ($q) => $q->whereHas('plot', fn ($pq) => $pq->where('project_block_id', $blockId)))
            ->when($plotNo !== '', fn ($q) => $q->whereHas('plot', fn ($pq) => $pq->where('plot_number', 'like', '%'.$plotNo.'%')))
            ->latest();

        if ($request->boolean('export')) {
            $rows = $query->get();

            return response()->streamDownload(function () use ($rows): void {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Booking No', 'Date', 'Customer', 'Mobile', 'Sponsor', 'Project', 'Block', 'Plot', 'Agreed Price', 'Paid', 'Balance', 'Status']);
                foreach ($rows as $row) {
                    $paid = $row->totalPaidAmount();
                    $balance = max(0.0, $row->netPayablePrice() - $paid);
                    fputcsv($out, [
                        $row->booking_number,
                        $row->created_at?->format('Y-m-d'),
                        $row->lead?->name ?? '',
                        $row->lead?->mobile ?? '',
                        $row->seller?->associate_code ?? '',
                        $row->plot?->project?->name ?? '',
                        $row->plot?->block?->name ?? $row->plot?->block_sector ?? '',
                        $row->plot?->plot_number ?? '',
                        (string) $row->agreed_price,
                        (string) $paid,
                        (string) $balance,
                        $row->status->label(),
                    ]);
                }
                fclose($out);
            }, 'flexi-booking-report-'.now()->format('Ymd-His').'.csv');
        }

        $pendingSummary = SalePayment::query()
            ->whereIn('booking_id', (clone $query)->select('id'))
            ->where('verification_status', 'PENDING')
            ->selectRaw('COUNT(*) as pending_count, COALESCE(SUM(paid_amount), 0) as pending_amount')
            ->first();

        $bookings = $query->paginate(20)->withQueryString();

        return view('admin.bookings.report', [
            'projects' => $projects,
            'bookings' => $bookings,
            'pendingVerificationAmount' => (float) ($pendingSummary?->pending_amount ?? 0),
            'pendingVerificationCount' => (int) ($pendingSummary?->pending_count ?? 0),
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'bookingId' => $bookingId,
            'customerId' => $customerId,
            'userName' => $userName,
            'sponsorId' => $sponsorId,
            'projectId' => $projectId,
            'blockId' => $blockId,
            'plotNo' => $plotNo,
        ]);
    }

    public function reverseForm(): View
    {
        $activeBookings = Booking::query()
            ->with(['lead', 'plot.project', 'payments', 'commissionLedgers'])
            ->latest()
            ->limit(100)
            ->get()
            ->filter(function (Booking $bk): bool {
                if ($bk->cancelled_at === null) {
                    return true;
                }

                return $bk->maxRefundableAmount() > 0.01;
            })
            ->values();

        return view('admin.bookings.reverse', [
            'activeBookings' => $activeBookings,
        ]);
    }

    public function reverseStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_number' => ['required', 'string', 'max:60'],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $booking = Booking::query()
            ->where('booking_number', trim($validated['booking_number']))
            ->first();

        if ($booking === null) {
            return back()->withInput()->withErrors(['booking_number' => 'Booking number not found.']);
        }

        $refundAmount = (float) ($validated['refund_amount'] ?? 0);
        $maxRefundable = max(0.0, round($booking->totalVerifiedPaidAmount() - (float) ($booking->refund_amount ?? 0), 2));
        if ($refundAmount > $maxRefundable + 0.01) {
            return back()->withInput()->withErrors([
                'refund_amount' => 'Refund amount (₹'.number_format($refundAmount, 2).') cannot exceed customer paid / remaining refundable amount (₹'.number_format($maxRefundable, 2).').',
            ]);
        }

        $result = $this->bookingService->cancelBooking(
            $request->user(),
            $booking,
            $refundAmount,
            trim((string) ($validated['reason'] ?: 'Reversed via Flexi Booking Reverse')),
        );

        if (! $result->success) {
            return back()->withInput()->withErrors(['refund_amount' => $result->message]);
        }

        return redirect()
            ->route('admin.bookings.report')
            ->with('status', 'Booking '.$booking->booking_number.' reversed and plot released.');
    }

    public function ledger(Request $request): View
    {
        $bookingId = trim($request->string('booking_id')->toString());
        $booking = null;
        $refundLogs = collect();

        if ($bookingId !== '') {
            $booking = Booking::query()
                ->with([
                    'lead',
                    'plot.project',
                    'plot.block',
                    'seller.user',
                    'payments' => fn ($q) => $q->orderBy('installment_no'),
                    'commissionLedgers' => fn ($q) => $q->with('associate.user')->orderBy('id'),
                ])
                ->where('booking_number', $bookingId)
                ->first();

            if ($booking !== null) {
                $refundLogs = AuditLog::query()
                    ->with('actor:id,name')
                    ->where('entity_type', Booking::class)
                    ->where('entity_id', $booking->id)
                    ->whereIn('action', ['BOOKING_CANCELLED', 'BOOKING_ADDITIONAL_REFUND'])
                    ->latest()
                    ->get();
            }
        }

        $recentBookings = Booking::query()
            ->with(['lead', 'plot'])
            ->latest()
            ->limit(100)
            ->get();

        return view('admin.bookings.ledger', [
            'bookingId' => $bookingId,
            'booking' => $booking,
            'refundLogs' => $refundLogs,
            'recentBookings' => $recentBookings,
        ]);
    }

    public function receipt(Booking $booking, ?SalePayment $payment = null): View
    {
        if ($payment !== null && $payment->booking_id !== $booking->id) {
            abort(404);
        }

        $booking->load(['lead', 'plot.project', 'plot.block', 'seller.user', 'payments' => fn ($q) => $q->orderBy('installment_no')]);

        return view('admin.bookings.receipt', [
            'booking' => $booking,
            'payment' => $payment,
            'settings' => CompanySettings::query()->latest('policy_version')->first(),
        ]);
    }
}
