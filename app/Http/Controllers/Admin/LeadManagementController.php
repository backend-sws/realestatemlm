<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Associate;
use App\Models\Lead;
use App\Models\LeadCategory;
use App\Models\LeadFollowUp;
use App\Models\LeadSource;
use App\Models\Project;
use App\Traits\NormalizesContact;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadManagementController extends Controller
{
    use NormalizesContact;

    public function categories(): View
    {
        return view('admin.leads.categories', [
            'categories' => LeadCategory::query()->orderBy('id')->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', 'unique:lead_categories,name'],
        ]);

        LeadCategory::query()->create([
            'name' => trim($validated['name']),
            'is_active' => true,
        ]);

        return redirect()->route('admin.leads.categories')->with('status', 'Lead category added successfully.');
    }

    public function updateCategory(Request $request, LeadCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', 'unique:lead_categories,name,'.$category->id],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.leads.categories')->with('status', 'Lead category updated.');
    }

    public function sources(): View
    {
        return view('admin.leads.sources', [
            'sources' => LeadSource::query()->orderBy('id')->get(),
        ]);
    }

    public function storeSource(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', 'unique:lead_sources,name'],
        ]);

        LeadSource::query()->create([
            'name' => trim($validated['name']),
            'is_active' => true,
        ]);

        return redirect()->route('admin.leads.sources')->with('status', 'Lead source added successfully.');
    }

    public function updateSource(Request $request, LeadSource $source): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', 'unique:lead_sources,name,'.$source->id],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $source->update([
            'name' => trim($validated['name']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.leads.sources')->with('status', 'Lead source updated.');
    }

    public function create(): View
    {
        return view('admin.leads.create', [
            'categories' => LeadCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'sources' => LeadSource::query()->where('is_active', true)->orderBy('name')->get(),
            'associates' => Associate::query()->with('user')->where('status', 'ACTIVE')->orderBy('associate_code')->get(),
            'projects' => Project::query()->where('status', 'ACTIVE')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'lead_source_id' => ['nullable', 'integer', 'exists:lead_sources,id'],
            'lead_category_id' => ['nullable', 'integer', 'exists:lead_categories,id'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'mobile' => ['required', 'string', 'min:10', 'max:20'],
            'alternate_mobile' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:160'],
            'estimated_price' => ['nullable', 'numeric', 'min:0'],
            'address' => ['nullable', 'string', 'max:500'],
            'country' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'regex:/^[1-9][0-9]{5}$/'],
            'lead_date' => ['nullable', 'date'],
            'follow_up_date' => ['nullable', 'date'],
            'next_follow_up_date' => ['nullable', 'date'],
            'status' => ['nullable', 'string', 'max:40'],
            'priority' => ['nullable', 'string', 'in:Low,Medium,High'],
            'remark' => ['nullable', 'string', 'max:1000'],
            'interested_project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'owner_associate_id' => ['nullable', 'integer', 'exists:associates,id'],
        ]);

        $normalizedMobile = $this->normalizeMobile($validated['mobile']) ?? preg_replace('/\D+/', '', $validated['mobile']);
        $normalizedEmail = $this->normalizeEmail($validated['email'] ?? null);
        $sourceObj = isset($validated['lead_source_id']) ? LeadSource::query()->find($validated['lead_source_id']) : null;

        DB::transaction(function () use ($request, $validated, $normalizedMobile, $normalizedEmail, $sourceObj): void {
            $lead = Lead::query()->create([
                'name' => trim($validated['name']),
                'mobile' => trim($validated['mobile']),
                'normalized_mobile' => $normalizedMobile,
                'alternate_mobile' => isset($validated['alternate_mobile']) ? trim($validated['alternate_mobile']) : null,
                'email' => isset($validated['email']) ? trim($validated['email']) : null,
                'normalized_email' => $normalizedEmail,
                'budget' => $validated['estimated_price'] ?? null,
                'estimated_price' => $validated['estimated_price'] ?? null,
                'source' => $sourceObj?->name ?? 'DIRECT',
                'lead_source_id' => $validated['lead_source_id'] ?? null,
                'lead_category_id' => $validated['lead_category_id'] ?? null,
                'address' => $validated['address'] ?? null,
                'country' => $validated['country'] ?? 'India',
                'state' => $validated['state'] ?? null,
                'city' => $validated['city'] ?? null,
                'pincode' => $validated['pincode'] ?? null,
                'lead_date' => $validated['lead_date'] ?? now()->toDateString(),
                'follow_up_date' => $validated['follow_up_date'] ?? null,
                'next_follow_up_date' => $validated['next_follow_up_date'] ?? null,
                'status' => $validated['status'] ?? 'NEW',
                'priority' => $validated['priority'] ?? 'Medium',
                'remark' => $validated['remark'] ?? null,
                'interested_project_id' => $validated['interested_project_id'] ?? null,
                'owner_associate_id' => $validated['owner_associate_id'] ?? null,
                'consent_given' => true,
                'first_touch_at' => now(),
                'created_by' => $request->user()->id,
            ]);

            if (! empty($validated['follow_up_date'])) {
                LeadFollowUp::query()->create([
                    'lead_id' => $lead->id,
                    'follow_up_date' => $validated['follow_up_date'],
                    'next_follow_up_date' => $validated['next_follow_up_date'] ?? null,
                    'status' => $lead->status,
                    'priority' => $lead->priority,
                    'remark' => $lead->remark,
                    'created_by' => $request->user()->id,
                ]);
            }
        });

        return redirect()->route('admin.leads.report')->with('status', 'Lead added successfully.');
    }

    public function report(Request $request): View|StreamedResponse
    {
        $query = Lead::query()->with(['category', 'leadSource', 'ownerAssociate.user', 'interestedProject']);
        $this->applyLeadFilters($query, $request);

        if ($request->string('export')->toString() === 'csv') {
            $rows = $query->latest()->get();

            return response()->streamDownload(function () use ($rows): void {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['#', 'Status', 'Priority', 'Category', 'Source', 'Name', 'Contact No', 'Email', 'Lead Date', 'Followup Date', 'Next Followup Date', 'Remark', 'Entry Date']);
                foreach ($rows as $i => $row) {
                    fputcsv($out, [
                        $i + 1,
                        $row->status,
                        $row->priority ?? 'Medium',
                        $row->category?->name ?? '—',
                        $row->leadSource?->name ?? $row->source,
                        $row->name,
                        $row->mobile,
                        $row->email ?? '',
                        $row->lead_date?->format('d/m/Y') ?? '',
                        $row->follow_up_date?->format('d/m/Y') ?? '',
                        $row->next_follow_up_date?->format('d/m/Y') ?? '',
                        $row->remark ?? '',
                        $row->created_at?->format('d/m/Y') ?? '',
                    ]);
                }
                fclose($out);
            }, 'lead-report-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('admin.leads.report', [
            'leads' => $query->latest()->paginate(20)->withQueryString(),
            'categories' => LeadCategory::query()->orderBy('name')->get(),
            'sources' => LeadSource::query()->orderBy('name')->get(),
        ]);
    }

    public function updateLeadRow(Request $request, Lead $lead): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'mobile' => ['required', 'string', 'min:10', 'max:20'],
            'email' => ['nullable', 'email', 'max:160'],
            'lead_category_id' => ['nullable', 'integer', 'exists:lead_categories,id'],
            'lead_source_id' => ['nullable', 'integer', 'exists:lead_sources,id'],
            'estimated_price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'string', 'max:40'],
            'priority' => ['required', 'string', 'in:Low,Medium,High'],
            'lead_date' => ['nullable', 'date'],
            'follow_up_date' => ['nullable', 'date'],
            'next_follow_up_date' => ['nullable', 'date'],
            'remark' => ['nullable', 'string', 'max:1000'],
        ]);

        $normalizedMobile = $this->normalizeMobile($validated['mobile']) ?? $lead->normalized_mobile;

        $lead->update([
            'name' => trim($validated['name']),
            'mobile' => trim($validated['mobile']),
            'normalized_mobile' => $normalizedMobile,
            'email' => $validated['email'] ?? $lead->email,
            'normalized_email' => $this->normalizeEmail($validated['email'] ?? $lead->email),
            'lead_category_id' => $validated['lead_category_id'] ?? $lead->lead_category_id,
            'lead_source_id' => $validated['lead_source_id'] ?? $lead->lead_source_id,
            'estimated_price' => $validated['estimated_price'] ?? $lead->estimated_price,
            'budget' => $validated['estimated_price'] ?? $lead->budget,
            'status' => $validated['status'],
            'priority' => $validated['priority'],
            'lead_date' => $validated['lead_date'] ?? $lead->lead_date,
            'follow_up_date' => $validated['follow_up_date'] ?? $lead->follow_up_date,
            'next_follow_up_date' => $validated['next_follow_up_date'] ?? $lead->next_follow_up_date,
            'remark' => $validated['remark'] ?? $lead->remark,
        ]);

        return back()->with('status', "Lead '{$lead->name}' updated.");
    }

    public function storeFollowUp(Request $request, Lead $lead): RedirectResponse
    {
        $validated = $request->validate([
            'follow_up_date' => ['required', 'date'],
            'next_follow_up_date' => ['nullable', 'date'],
            'status' => ['required', 'string', 'max:40'],
            'priority' => ['required', 'string', 'in:Low,Medium,High'],
            'remark' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $lead, $validated): void {
            LeadFollowUp::query()->create([
                'lead_id' => $lead->id,
                'follow_up_date' => $validated['follow_up_date'],
                'next_follow_up_date' => $validated['next_follow_up_date'] ?? null,
                'status' => $validated['status'],
                'priority' => $validated['priority'],
                'remark' => $validated['remark'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $lead->update([
                'follow_up_date' => $validated['follow_up_date'],
                'next_follow_up_date' => $validated['next_follow_up_date'] ?? $lead->next_follow_up_date,
                'status' => $validated['status'],
                'priority' => $validated['priority'],
                'remark' => $validated['remark'] ?? $lead->remark,
            ]);
        });

        return back()->with('status', "Follow-up logged for '{$lead->name}'.");
    }

    public function followUps(Request $request): View|StreamedResponse
    {
        $query = LeadFollowUp::query()->with(['lead.category', 'creator']);

        $name = trim($request->string('name')->toString());
        $contact = trim($request->string('contact')->toString());
        $categoryId = $request->integer('category_id') ?: null;
        $status = trim($request->string('status')->toString());
        $fromFollow = $request->string('from_follow_up_date')->toString();
        $toFollow = $request->string('to_follow_up_date')->toString();
        $fromNext = $request->string('from_next_follow_up_date')->toString();
        $toNext = $request->string('to_next_follow_up_date')->toString();

        $query->when($name !== '', fn ($q) => $q->whereHas('lead', fn ($lq) => $lq->where('name', 'like', "%{$name}%")))
            ->when($contact !== '', fn ($q) => $q->whereHas('lead', fn ($lq) => $lq->where('mobile', 'like', "%{$contact}%")->orWhere('normalized_mobile', 'like', "%{$contact}%")))
            ->when($categoryId !== null, fn ($q) => $q->whereHas('lead', fn ($lq) => $lq->where('lead_category_id', $categoryId)))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($fromFollow !== '', fn ($q) => $q->whereDate('follow_up_date', '>=', $fromFollow))
            ->when($toFollow !== '', fn ($q) => $q->whereDate('follow_up_date', '<=', $toFollow))
            ->when($fromNext !== '', fn ($q) => $q->whereDate('next_follow_up_date', '>=', $fromNext))
            ->when($toNext !== '', fn ($q) => $q->whereDate('next_follow_up_date', '<=', $toNext));

        if ($request->string('export')->toString() === 'csv') {
            $rows = $query->latest('follow_up_date')->get();

            return response()->streamDownload(function () use ($rows): void {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['#', 'Priority', 'Status', 'Category', 'Lead Name', 'Contact No', 'Follow-Up Date', 'Next Follow-Up Date', 'Remark', 'Logged By']);
                foreach ($rows as $i => $row) {
                    fputcsv($out, [
                        $i + 1,
                        $row->priority ?? 'Medium',
                        $row->status ?? '',
                        $row->lead?->category?->name ?? '—',
                        $row->lead?->name ?? '—',
                        $row->lead?->mobile ?? '—',
                        $row->follow_up_date?->format('d/m/Y') ?? '',
                        $row->next_follow_up_date?->format('d/m/Y') ?? '',
                        $row->remark ?? '',
                        $row->creator?->name ?? 'System',
                    ]);
                }
                fclose($out);
            }, 'follow-up-report-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('admin.leads.follow-ups', [
            'followUps' => $query->latest('follow_up_date')->paginate(20)->withQueryString(),
            'categories' => LeadCategory::query()->orderBy('name')->get(),
        ]);
    }

    private function applyLeadFilters(Builder $query, Request $request): void
    {
        $name = trim($request->string('name')->toString());
        $contact = trim($request->string('contact')->toString());
        $categoryId = $request->integer('category_id') ?: null;
        $status = trim($request->string('status')->toString());
        $fromLead = $request->string('from_lead_date')->toString();
        $toLead = $request->string('to_lead_date')->toString();
        $fromFollow = $request->string('from_follow_up_date')->toString();
        $toFollow = $request->string('to_follow_up_date')->toString();
        $fromNext = $request->string('from_next_follow_up_date')->toString();
        $toNext = $request->string('to_next_follow_up_date')->toString();

        $query->when($name !== '', fn ($q) => $q->where('name', 'like', "%{$name}%"))
            ->when($contact !== '', fn ($q) => $q->where(fn ($sq) => $sq->where('mobile', 'like', "%{$contact}%")->orWhere('normalized_mobile', 'like', "%{$contact}%")))
            ->when($categoryId !== null, fn ($q) => $q->where('lead_category_id', $categoryId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($fromLead !== '', fn ($q) => $q->whereDate('lead_date', '>=', $fromLead))
            ->when($toLead !== '', fn ($q) => $q->whereDate('lead_date', '<=', $toLead))
            ->when($fromFollow !== '', fn ($q) => $q->whereDate('follow_up_date', '>=', $fromFollow))
            ->when($toFollow !== '', fn ($q) => $q->whereDate('follow_up_date', '<=', $toFollow))
            ->when($fromNext !== '', fn ($q) => $q->whereDate('next_follow_up_date', '>=', $fromNext))
            ->when($toNext !== '', fn ($q) => $q->whereDate('next_follow_up_date', '<=', $toNext));
    }
}
