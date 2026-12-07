<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLeadRequest;
use App\Http\Requests\Admin\StoreSiteVisitRequest;
use App\Models\Associate;
use App\Models\LandingInquiry;
use App\Models\Lead;
use App\Models\Project;
use App\Models\SiteVisit;
use App\Services\LeadService;
use App\Services\SiteVisitService;
use App\Traits\NormalizesContact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeadController extends Controller
{
    use NormalizesContact;

    public function __construct(
        private readonly LeadService $leadService,
        private readonly SiteVisitService $siteVisitService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();
        $statusFilter = $request->string('status')->toString();
        $projectFilter = $request->integer('project_id') ?: null;

        $leads = Lead::query()
            ->with(['ownerAssociate.user', 'interestedProject', 'duplicateOf'])
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.trim($search).'%';
                $query->where(function ($q) use ($term): void {
                    $q->where('name', 'like', $term)
                        ->orWhere('normalized_mobile', 'like', $term)
                        ->orWhere('normalized_email', 'like', $term)
                        ->orWhere('city', 'like', $term);
                });
            })
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($projectFilter !== null, fn ($q) => $q->where('interested_project_id', $projectFilter))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.leads.index', [
            'leads' => $leads,
            'duplicateLeads' => Lead::query()->with(['ownerAssociate.user', 'duplicateOf.ownerAssociate.user'])->where('status', 'DUPLICATE_PENDING')->latest()->get(),
            'projects' => Project::query()->where('status', 'ACTIVE')->get(),
            'associates' => Associate::query()->with('user')->where('status', 'ACTIVE')->get(),
            'siteVisits' => SiteVisit::query()->with(['lead', 'project', 'assignedAssociate.user'])->latest('scheduled_at')->paginate(10, ['*'], 'visits_page')->withQueryString(),
            'search' => $search,
            'statusFilter' => $statusFilter,
            'projectFilter' => $projectFilter,
        ]);
    }

    public function store(StoreLeadRequest $request): RedirectResponse
    {
        $result = $this->leadService->createLead($request->user(), $request->validated());

        return $this->respondWithResult($request, $result, 'admin.leads.index');
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        if ($request->filled('mobile')) {
            $normalized = $this->normalizeMobile((string) $request->input('mobile'));
            if ($normalized !== null) {
                $request->merge(['mobile' => $normalized]);
            }
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'mobile' => ['required', 'string', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'source' => ['required', 'string', 'max:64'],
            'interested_project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'owner_associate_id' => ['nullable', 'integer', 'exists:associates,id'],
            'status' => ['required', 'string', 'in:NEW,CONTACTED,SITE_VISIT_SCHEDULED,NEGOTIATION,CONVERTED,DUPLICATE_PENDING,CLOSED'],
        ]);

        $result = $this->leadService->updateLead($request->user(), $lead, $validated);

        return $this->respondWithResult($request, $result, 'admin.leads.index');
    }

    public function resolveDuplicate(Request $request, Lead $lead): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:ASSIGN_OWNER,MERGE_CLOSE'],
            'winning_associate_id' => ['nullable', 'integer', 'exists:associates,id'],
            'resolution_notes' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $result = $this->leadService->resolveDuplicate(
            $request->user(),
            $lead,
            isset($validated['winning_associate_id']) ? (int) $validated['winning_associate_id'] : null,
            $validated['decision'],
            $validated['resolution_notes'],
        );

        return $this->respondWithResult($request, $result, 'admin.leads.index');
    }

    public function convertInquiry(Request $request, LandingInquiry $inquiry): RedirectResponse
    {
        $validated = $request->validate([
            'owner_associate_id' => ['nullable', 'integer', 'exists:associates,id'],
        ]);

        $result = $this->leadService->convertInquiryToLead(
            $request->user(),
            $inquiry,
            isset($validated['owner_associate_id']) ? (int) $validated['owner_associate_id'] : null,
        );

        return $this->respondWithResult($request, $result, 'admin.leads.index');
    }

    public function scheduleVisit(StoreSiteVisitRequest $request): RedirectResponse
    {
        $result = $this->siteVisitService->scheduleVisit($request->user(), $request->validated());

        return $this->respondWithResult($request, $result, 'admin.leads.index');
    }

    public function updateVisit(Request $request, SiteVisit $visit): RedirectResponse
    {
        $validated = $request->validate([
            'outcome' => ['required', 'string', 'in:SCHEDULED,COMPLETED,INTERESTED,NOT_INTERESTED,NO_SHOW'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $result = $this->siteVisitService->updateOutcome($request->user(), $visit, $validated['outcome'], $validated['notes'] ?? null);

        return $this->respondWithResult($request, $result, 'admin.leads.index');
    }
}
