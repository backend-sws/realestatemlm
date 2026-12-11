<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Associate;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\LandingInquiry;
use App\Models\Lead;
use App\Models\SupportTicket;
use App\Models\User;
use App\Traits\NormalizesContact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerManagementController extends Controller
{
    use NormalizesContact;

    public function index(Request $request): View|StreamedResponse
    {
        $search = trim($request->string('search')->toString());
        $statusFilter = $request->string('status')->toString();

        $query = User::query()
            ->with('referredByAssociate.user')
            ->where('role', UserRole::Customer->value)
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('mobile', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('city', 'like', $term)
                        ->orWhere('state', 'like', $term);
                });
            })
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->latest();

        if ($request->boolean('export')) {
            $rows = $query->get();

            return response()->streamDownload(function () use ($rows): void {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['ID', 'Name', 'Father/Husband', 'Mobile', 'Email', 'Sponsor', 'City', 'State', 'Pincode', 'PAN', 'Nominee', 'Status', 'Joined']);
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->id,
                        $row->name,
                        $row->father_husband_name ?? '',
                        $row->mobile,
                        $row->email,
                        $row->referredByAssociate?->associate_code ?? 'Direct',
                        $row->city ?? '',
                        $row->state ?? '',
                        $row->pincode ?? '',
                        $row->pan_number ?? '',
                        $row->nominee_name ?? '',
                        $row->status,
                        $row->created_at?->format('Y-m-d'),
                    ]);
                }
                fclose($out);
            }, 'customer-report-'.now()->format('Ymd-His').'.csv');
        }

        $customers = $query->paginate(20)->withQueryString();

        $customerList = $customers->getCollection();
        $mobiles = $customerList->pluck('mobile')->filter()->unique()->values()->all();
        $emails = $customerList->pluck('email')->filter()->unique()->values()->all();

        $bookingsByCustomer = [];
        if ($mobiles !== [] || $emails !== []) {
            $allBookings = Booking::query()
                ->with(['lead', 'plot.project', 'payments'])
                ->whereHas('lead', function ($q) use ($mobiles, $emails): void {
                    $q->whereIn('normalized_mobile', $mobiles)
                        ->orWhereIn('normalized_email', $emails);
                })
                ->latest()
                ->get();

            foreach ($customerList as $cust) {
                $matched = $allBookings->filter(function (Booking $bk) use ($cust): bool {
                    return ($cust->mobile && $bk->lead?->normalized_mobile === $cust->mobile)
                        || ($cust->email && $bk->lead?->normalized_email === $cust->email);
                })->values();

                $netTotal = $matched->whereNull('cancelled_at')->sum(fn (Booking $b): float => $b->netPayablePrice());
                $paidTotal = $matched->whereNull('cancelled_at')->sum(fn (Booking $b): float => $b->totalPaidAmount());

                $bookingsByCustomer[$cust->id] = [
                    'bookings' => $matched,
                    'net_total' => $netTotal,
                    'paid_total' => $paidTotal,
                    'balance_due' => max(0.0, $netTotal - $paidTotal),
                ];
            }
        }

        $activeAllBookings = Booking::query()->whereNull('cancelled_at')->withSum('payments as paid_sum', 'paid_amount')->get(['id', 'agreed_price', 'discount_amount']);
        $globalNet = $activeAllBookings->sum(fn (Booking $b): float => $b->netPayablePrice());
        $globalPaid = $activeAllBookings->sum(fn (Booking $b): float => (float) ($b->paid_sum ?? 0));

        return view('admin.customers.index', [
            'customers' => $customers,
            'bookingsByCustomer' => $bookingsByCustomer,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'counts' => [
                'total' => User::query()->where('role', UserRole::Customer->value)->count(),
                'active' => User::query()->where('role', UserRole::Customer->value)->where('status', 'ACTIVE')->count(),
                'inactive' => User::query()->where('role', UserRole::Customer->value)->where('status', '!=', 'ACTIVE')->count(),
                'net_sales' => $globalNet,
                'paid_total' => $globalPaid,
                'balance_due' => max(0.0, $globalNet - $globalPaid),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.customers.create', [
            'sponsors' => Associate::query()->with('user')->where('status', 'ACTIVE')->orderBy('associate_code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('mobile')) {
            $normalized = $this->normalizeMobile((string) $request->input('mobile'));
            if ($normalized !== null) {
                $request->merge(['mobile' => $normalized]);
            }
        }

        $validated = $request->validate([
            'sponsor_code' => ['nullable', 'string', 'max:32'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'mobile' => ['required', 'string', 'regex:/^[6-9]\d{9}$/', 'unique:users,mobile'],
            'father_husband_name' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'gender' => ['nullable', 'string', 'in:Male,Female,Other'],
            'address' => ['nullable', 'string', 'max:500'],
            'country' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'pan_number' => ['nullable', 'string', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]{1}$/'],
            'pincode' => ['nullable', 'string', 'regex:/^[1-9][0-9]{5}$/'],
            'date_of_birth' => ['nullable', 'date'],
            'nominee_name' => ['nullable', 'string', 'max:150'],
            'nominee_relation' => ['nullable', 'string', 'max:80'],
            'profile_photo' => ['nullable', 'image', 'max:4096'],
            'password' => ['required', Password::min(8)->letters()->numbers()],
        ]);

        $sponsor = null;
        if (! empty($validated['sponsor_code'])) {
            $code = strtoupper(trim($validated['sponsor_code']));
            $sponsor = Associate::query()
                ->where('associate_code', $code)
                ->orWhere('referral_code', $code)
                ->first();

            if ($sponsor === null) {
                return back()->withInput()->withErrors(['sponsor_code' => 'Sponsor ID / Code not found.']);
            }
        }

        $photoPath = null;
        if ($request->hasFile('profile_photo')) {
            $photoPath = Storage::disk('local')->putFile('profile-photos', $request->file('profile_photo'));
        }

        $customer = DB::transaction(function () use ($validated, $sponsor, $photoPath, $request): User {
            $user = User::query()->create([
                'name' => trim($validated['name']),
                'father_husband_name' => $validated['father_husband_name'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'email' => strtolower(trim($validated['email'])),
                'mobile' => $validated['mobile'],
                'profile_photo_path' => $photoPath,
                'address' => $validated['address'] ?? null,
                'country' => $validated['country'] ?? 'India',
                'state' => $validated['state'] ?? null,
                'district' => $validated['district'] ?? null,
                'city' => $validated['city'] ?? null,
                'landmark' => $validated['landmark'] ?? null,
                'pincode' => $validated['pincode'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'pan_number' => ! empty($validated['pan_number']) ? strtoupper(trim($validated['pan_number'])) : null,
                'nominee_name' => $validated['nominee_name'] ?? null,
                'nominee_relation' => $validated['nominee_relation'] ?? null,
                'password' => $validated['password'],
                'role' => UserRole::Customer,
                'status' => 'ACTIVE',
                'referred_by_associate_id' => $sponsor?->id,
            ]);

            $existingLead = Lead::query()
                ->where('normalized_mobile', $user->mobile)
                ->orWhere('normalized_email', $user->email)
                ->first();

            if ($existingLead === null) {
                Lead::query()->create([
                    'lead_code' => 'LD-'.strtoupper(Str::random(7)),
                    'name' => $user->name,
                    'mobile' => $user->mobile,
                    'normalized_mobile' => $user->mobile,
                    'email' => $user->email,
                    'normalized_email' => $user->email,
                    'city' => $user->city,
                    'associate_id' => $sponsor?->id,
                    'source' => 'ADMIN_CUSTOMER_ONBOARD',
                    'status' => 'QUALIFIED',
                ]);
            }

            AuditLog::query()->create([
                'actor_id' => $request->user()?->id,
                'action' => 'CUSTOMER_CREATED_BY_ADMIN',
                'entity_type' => User::class,
                'entity_id' => $user->id,
                'after_state' => ['email' => $user->email, 'mobile' => $user->mobile, 'sponsor_id' => $sponsor?->id],
                'reason' => 'Customer onboarded via Customer Management',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
            ]);

            return $user;
        });

        return redirect()
            ->route('admin.customers.show', $customer)
            ->with('status', 'Customer '.$customer->name.' created successfully.');
    }

    public function show(User $customer): View
    {
        abort_unless($customer->role === UserRole::Customer, 404);

        $customer->load('referredByAssociate.user');

        $bookings = Booking::query()
            ->with(['plot.project', 'seller.user', 'payments'])
            ->whereHas('lead', function ($q) use ($customer): void {
                $q->where('normalized_mobile', $customer->mobile)
                    ->orWhere('normalized_email', $customer->email);
            })
            ->latest()
            ->get();

        $tickets = SupportTicket::query()
            ->where('user_id', $customer->id)
            ->latest()
            ->get();

        $normalizedCustMobile = $this->normalizeMobile((string) $customer->mobile) ?? (string) $customer->mobile;
        $plotInquiries = LandingInquiry::query()
            ->where('inquiry_type', 'PLOT_CALLBACK')
            ->where(function ($q) use ($normalizedCustMobile, $customer): void {
                $q->where('normalized_mobile', $normalizedCustMobile)
                    ->orWhere('notes', 'like', "%({$customer->email})%");
            })
            ->latest()
            ->get();

        $payments = $bookings->flatMap(function (Booking $bk) {
            return $bk->payments->map(function ($pmt) use ($bk) {
                $pmt->booking_number_label = $bk->booking_number;
                $pmt->plot_label = ($bk->plot?->project?->name ?? '').' / '.($bk->plot?->plot_number ?? '');

                return $pmt;
            });
        })->sortByDesc('paid_at')->values();

        $netTotal = $bookings->whereNull('cancelled_at')->sum(fn (Booking $b): float => $b->netPayablePrice());
        $paidTotal = $bookings->whereNull('cancelled_at')->sum(fn (Booking $b): float => $b->totalPaidAmount());

        return view('admin.customers.show', [
            'customer' => $customer,
            'bookings' => $bookings,
            'payments' => $payments,
            'summary' => [
                'net_total' => $netTotal,
                'paid_total' => $paidTotal,
                'balance_due' => max(0.0, $netTotal - $paidTotal),
            ],
            'tickets' => $tickets,
            'plotInquiries' => $plotInquiries,
        ]);
    }

    public function loginReport(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $statusFilter = $request->string('status')->toString();

        $customers = User::query()
            ->with('referredByAssociate.user')
            ->where('role', UserRole::Customer->value)
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('mobile', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->orderByDesc('last_login_at')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.customers.login-report', [
            'customers' => $customers,
            'search' => $search,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function toggleStatus(Request $request, User $customer): RedirectResponse
    {
        abort_unless($customer->role === UserRole::Customer, 404);

        $newStatus = strtoupper((string) $customer->status) === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
        $customer->update(['status' => $newStatus]);

        return back()->with('status', 'Customer '.$customer->name.' marked '.$newStatus.'.');
    }

    public function toggleProfileLock(Request $request, User $customer): RedirectResponse
    {
        abort_unless($customer->role === UserRole::Customer, 404);

        $newLocked = ! $customer->is_profile_locked;
        $customer->update(['is_profile_locked' => $newLocked]);

        AuditLog::query()->create([
            'actor_id' => $request->user()?->id,
            'action' => $newLocked ? 'CUSTOMER_PROFILE_LOCKED' : 'CUSTOMER_PROFILE_UNLOCKED',
            'entity_type' => User::class,
            'entity_id' => $customer->id,
            'after_state' => ['is_profile_locked' => $newLocked],
            'reason' => $newLocked ? 'Admin locked completed customer profile' : 'Admin unlocked customer profile for editing',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);

        return back()->with('status', 'Customer profile '.($newLocked ? 'locked' : 'unlocked').' for '.$customer->name.'.');
    }
}
