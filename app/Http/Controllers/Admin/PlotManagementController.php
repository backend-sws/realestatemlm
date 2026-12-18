<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PlotStatus;
use App\Http\Controllers\Controller;
use App\Models\PlcCharge;
use App\Models\Plot;
use App\Models\PlotHold;
use App\Models\Project;
use App\Models\ProjectBlock;
use App\Services\IdFormatService;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlotManagementController extends Controller
{
    use Auditable;

    public function plcIndex(Request $request): View
    {
        $plcs = PlcCharge::query()->orderBy('name')->get();
        $editingPlc = $request->filled('edit')
            ? PlcCharge::query()->find($request->integer('edit'))
            : null;

        return view('admin.plot-management.plc', [
            'plcs' => $plcs,
            'editingPlc' => $editingPlc,
        ]);
    }

    public function storePlc(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:plc_charges,name'],
            'amount' => ['required', 'numeric', 'min:0', 'max:100000'],
            'charge_type' => ['nullable', 'string', 'in:PERCENTAGE,PER_SQFT,FIXED'],
        ]);

        $plc = PlcCharge::query()->create([
            'name' => strtoupper(trim($validated['name'])),
            'amount' => $validated['amount'],
            'charge_type' => $validated['charge_type'] ?? 'PERCENTAGE',
            'is_active' => true,
        ]);

        $this->recordAudit('PLC_CREATED', PlcCharge::class, $plc->id, after: $plc->only(['name', 'amount', 'charge_type']));

        return redirect()->route('admin.plot-management.plc')->with('status', 'PLC charge added successfully.');
    }

    public function updatePlc(Request $request, PlcCharge $plc): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('plc_charges', 'name')->ignore($plc->id)],
            'amount' => ['required', 'numeric', 'min:0', 'max:100000'],
            'charge_type' => ['nullable', 'string', 'in:PERCENTAGE,PER_SQFT,FIXED'],
        ]);

        $before = $plc->only(['name', 'amount', 'charge_type']);
        $plc->update([
            'name' => strtoupper(trim($validated['name'])),
            'amount' => $validated['amount'],
            'charge_type' => $validated['charge_type'] ?? $plc->charge_type,
        ]);

        $this->recordAudit('PLC_UPDATED', PlcCharge::class, $plc->id, before: $before, after: $plc->only(['name', 'amount', 'charge_type']));

        return redirect()->route('admin.plot-management.plc')->with('status', 'PLC charge updated.');
    }

    public function destroyPlc(PlcCharge $plc): RedirectResponse
    {
        if (Plot::query()->where('plc_charge_id', $plc->id)->exists()) {
            return redirect()
                ->route('admin.plot-management.plc')
                ->withErrors(['plc' => "PLC charge \"{$plc->name}\" cannot be deleted because it is assigned to existing plots."]);
        }

        $before = $plc->only(['name', 'amount', 'charge_type']);
        $plcId = $plc->id;
        $plc->delete();

        $this->recordAudit('PLC_DELETED', PlcCharge::class, $plcId, before: $before);

        return redirect()->route('admin.plot-management.plc')->with('status', 'PLC charge removed.');
    }

    public function projectsIndex(Request $request): View
    {
        $projects = Project::query()
            ->withCount(['plots', 'blocks'])
            ->latest()
            ->paginate(20);

        $editingProject = $request->filled('edit')
            ? Project::query()->find($request->integer('edit'))
            : null;

        return view('admin.plot-management.projects', [
            'projects' => $projects,
            'editingProject' => $editingProject,
        ]);
    }

    public function storeProject(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'location' => ['required', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'layout_image' => ['nullable', 'image', 'max:5120'],
        ]);

        $coverPath = null;
        if ($request->hasFile('layout_image')) {
            $storedPath = Storage::disk('local')->putFile('cms', $request->file('layout_image'));
            $coverPath = 'cms-asset/'.basename((string) $storedPath);
        }

        $projectCode = app(IdFormatService::class)->generate(
            'project',
            fn (string $code): bool => Project::query()->where('project_code', $code)->exists(),
        );

        $project = Project::query()->create([
            'project_code' => $projectCode,
            'name' => trim($validated['name']),
            'location' => trim($validated['location']),
            'city' => isset($validated['city']) ? trim($validated['city']) : null,
            'state' => isset($validated['state']) && $validated['state'] !== '' ? trim($validated['state']) : null,
            'district' => isset($validated['district']) && $validated['district'] !== '' ? trim($validated['district']) : null,
            'commission_rate' => isset($validated['commission_rate']) && $validated['commission_rate'] !== '' ? round((float) $validated['commission_rate'], 2) : null,
            'rera_status' => 'EXEMPT_VERIFIED',
            'status' => 'ACTIVE',
            'is_featured_on_landing' => true,
            'cover_image_path' => $coverPath,
        ]);

        $this->recordAudit('PROJECT_CREATED_PM', Project::class, $project->id, after: $project->only(['project_code', 'name', 'location', 'city', 'state', 'district']));

        return redirect()->route('admin.plot-management.projects')->with('status', 'Project created successfully.');
    }

    public function updateProject(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'location' => ['required', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'layout_image' => ['nullable', 'image', 'max:5120'],
        ]);

        $before = $project->only(['name', 'location', 'city', 'state', 'district', 'commission_rate']);
        $data = [
            'name' => trim($validated['name']),
            'location' => trim($validated['location']),
            'city' => isset($validated['city']) ? trim($validated['city']) : null,
            'state' => isset($validated['state']) && $validated['state'] !== '' ? trim($validated['state']) : null,
            'district' => isset($validated['district']) && $validated['district'] !== '' ? trim($validated['district']) : null,
            'commission_rate' => isset($validated['commission_rate']) && $validated['commission_rate'] !== '' ? round((float) $validated['commission_rate'], 2) : null,
        ];

        if ($request->hasFile('layout_image')) {
            $storedPath = Storage::disk('local')->putFile('cms', $request->file('layout_image'));
            $data['cover_image_path'] = 'cms-asset/'.basename((string) $storedPath);
        }

        $project->update($data);

        $this->recordAudit('PROJECT_UPDATED_PM', Project::class, $project->id, before: $before, after: $project->only(['name', 'location', 'city', 'state', 'district']));

        return redirect()->route('admin.plot-management.projects')->with('status', 'Project updated successfully.');
    }

    public function blocksIndex(Request $request): View
    {
        $projects = Project::query()->orderBy('name')->get();
        $blocks = ProjectBlock::query()
            ->with('project')
            ->withCount('plots')
            ->latest()
            ->paginate(25);

        $editingBlock = $request->filled('edit')
            ? ProjectBlock::query()->find($request->integer('edit'))
            : null;

        return view('admin.plot-management.blocks', [
            'projects' => $projects,
            'blocks' => $blocks,
            'editingBlock' => $editingBlock,
        ]);
    }

    public function storeBlock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('project_blocks', 'name')->where('project_id', $request->integer('project_id')),
            ],
        ]);

        $block = ProjectBlock::query()->create([
            'project_id' => $validated['project_id'],
            'name' => trim($validated['name']),
        ]);

        // Re-link any orphaned plots whose block_sector matches this block name
        Plot::query()
            ->where('project_id', $block->project_id)
            ->whereNull('project_block_id')
            ->where('block_sector', $block->name)
            ->update(['project_block_id' => $block->id]);

        return redirect()->route('admin.plot-management.blocks')->with('status', 'Block added successfully.');
    }

    public function updateBlock(Request $request, ProjectBlock $block): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('project_blocks', 'name')
                    ->where('project_id', $request->integer('project_id'))
                    ->ignore($block->id),
            ],
        ]);

        $block->update([
            'project_id' => $validated['project_id'],
            'name' => trim($validated['name']),
        ]);

        return redirect()->route('admin.plot-management.blocks')->with('status', 'Block updated successfully.');
    }

    public function destroyBlock(ProjectBlock $block): RedirectResponse
    {
        if ($block->plots()->exists()) {
            return redirect()
                ->route('admin.plot-management.blocks')
                ->withErrors(['block' => "Block \"{$block->name}\" cannot be deleted because it has existing plots. Delete or move its plots first."]);
        }

        $block->delete();

        return redirect()->route('admin.plot-management.blocks')->with('status', 'Block deleted.');
    }

    public function plotsCreate(): View
    {
        $projects = Project::query()
            ->with('blocks')
            ->orderBy('name')
            ->get();

        $plcs = PlcCharge::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.plot-management.add-plot', [
            'projects' => $projects,
            'plcs' => $plcs,
            'propertyTypes' => ['Residential Plot', 'Commercial Plot', 'Farmhouse Plot', 'Villa Plot', 'Corner Plot'],
            'facings' => ['East', 'West', 'North', 'South', 'North-East', 'North-West', 'South-East', 'South-West'],
        ]);
    }

    public function storePlots(Request $request): RedirectResponse
    {
        $projectValidated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'project_block_id' => ['required', 'integer', 'exists:project_blocks,id'],
        ]);

        if ($request->has('ranges')) {
            $rangesValidated = $request->validate([
                'ranges' => ['required', 'array', 'min:1', 'max:20'],
                'ranges.*.property_type' => ['required', 'string', 'max:80'],
                'ranges.*.plot_no_from' => ['required', 'integer', 'min:1', 'max:99999'],
                'ranges.*.plot_no_to' => ['nullable', 'integer', 'min:1', 'max:99999'],
                'ranges.*.area' => ['required', 'numeric', 'min:50', 'max:1000000'],
                'ranges.*.width_ft' => ['nullable', 'numeric', 'min:1', 'max:5000'],
                'ranges.*.length_ft' => ['nullable', 'numeric', 'min:1', 'max:5000'],
                'ranges.*.plc_charge_id' => ['nullable', 'integer', 'exists:plc_charges,id'],
                'ranges.*.suffix' => ['nullable', 'string', 'max:20'],
                'ranges.*.rate_per_sqft' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
                'ranges.*.commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            ]);
            $rawRanges = $rangesValidated['ranges'];
        } else {
            $singleValidated = $request->validate([
                'property_type' => ['required', 'string', 'max:80'],
                'plot_no_from' => ['required', 'integer', 'min:1', 'max:99999'],
                'plot_no_to' => ['nullable', 'integer', 'gte:plot_no_from', 'max:99999'],
                'area' => ['required', 'numeric', 'min:50', 'max:1000000'],
                'facing' => ['nullable', 'string', 'max:50'],
                'width_ft' => ['nullable', 'numeric', 'min:1', 'max:5000'],
                'length_ft' => ['nullable', 'numeric', 'min:1', 'max:5000'],
                'plc_charge_id' => ['nullable', 'integer', 'exists:plc_charges,id'],
                'suffix' => ['nullable', 'string', 'max:20'],
                'rate_per_sqft' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
                'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            ]);
            $rawRanges = [$singleValidated];
        }

        $block = ProjectBlock::query()
            ->where('id', $projectValidated['project_block_id'])
            ->where('project_id', $projectValidated['project_id'])
            ->firstOrFail();

        $totalRequested = 0;
        $batchNumbers = [];
        $preparedRanges = [];

        foreach ($rawRanges as $idx => $range) {
            $from = (int) $range['plot_no_from'];
            $to = (int) ($range['plot_no_to'] ?: $from);

            if ($to < $from) {
                return back()->withInput()->withErrors([
                    "ranges.{$idx}.plot_no_to" => 'Plot No To must be greater than or equal to Plot No From.',
                ]);
            }

            $totalRequested += ($to - $from + 1);
            if ($totalRequested > 1000) {
                return back()->withInput()->withErrors([
                    'ranges' => 'You can generate at most 1000 plots across all ranges in one batch.',
                ]);
            }

            $suffix = isset($range['suffix']) ? trim((string) $range['suffix']) : '';
            for ($num = $from; $num <= $to; $num++) {
                $plotNumber = $block->name.'-'.$num.($suffix !== '' ? '-'.$suffix : '');
                if (isset($batchNumbers[$plotNumber])) {
                    return back()->withInput()->withErrors([
                        "ranges.{$idx}.plot_no_from" => "Plot number {$plotNumber} overlaps with another range in this batch.",
                    ]);
                }
                $batchNumbers[$plotNumber] = true;
            }

            $plc = ! empty($range['plc_charge_id'])
                ? PlcCharge::query()->find($range['plc_charge_id'])
                : null;
            $isCorner = $plc !== null && str_contains(strtoupper($plc->name), 'CORNER');
            $area = (float) $range['area'];
            $rate = isset($range['rate_per_sqft']) && (float) $range['rate_per_sqft'] > 0
                ? (float) $range['rate_per_sqft']
                : 1200.0;
            $basePrice = round($area * $rate, 2);
            $plcAmount = 0.0;
            if ($plc !== null) {
                $plcAmount = $plc->charge_type === 'PERCENTAGE'
                    ? round($basePrice * ((float) $plc->amount / 100), 2)
                    : round((float) $plc->amount * $area, 2);
            }

            $preparedRanges[] = [
                'from' => $from,
                'to' => $to,
                'suffix' => $suffix,
                'property_type' => $range['property_type'],
                'area' => $area,
                'width_ft' => $range['width_ft'] ?? null,
                'length_ft' => $range['length_ft'] ?? null,
                'facing' => $range['facing'] ?? null,
                'plc_charge_id' => $range['plc_charge_id'] ?? null,
                'is_corner' => $isCorner,
                'base_price' => $basePrice,
                'premium_discount' => $plcAmount,
                'plc_amount' => $plcAmount,
                'commission_rate' => isset($range['commission_rate']) && $range['commission_rate'] !== '' ? round((float) $range['commission_rate'], 2) : null,
            ];
        }

        $createdCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use (
            $preparedRanges,
            $block,
            $projectValidated,
            &$createdCount,
            &$skippedCount
        ): void {
            foreach ($preparedRanges as $range) {
                for ($num = $range['from']; $num <= $range['to']; $num++) {
                    $plotNumber = $block->name.'-'.$num.($range['suffix'] !== '' ? '-'.$range['suffix'] : '');

                    $exists = Plot::query()
                        ->where('project_id', $projectValidated['project_id'])
                        ->where('plot_number', $plotNumber)
                        ->exists();

                    if ($exists) {
                        $skippedCount++;

                        continue;
                    }

                    Plot::query()->create([
                        'project_id' => $projectValidated['project_id'],
                        'project_block_id' => $block->id,
                        'plot_number' => $plotNumber,
                        'suffix' => $range['suffix'] !== '' ? $range['suffix'] : null,
                        'block_sector' => $block->name,
                        'property_type' => $range['property_type'],
                        'area' => $range['area'],
                        'unit' => 'SQ_FT',
                        'width_ft' => $range['width_ft'],
                        'length_ft' => $range['length_ft'],
                        'facing' => $range['facing'],
                        'plc_charge_id' => $range['plc_charge_id'],
                        'is_corner' => $range['is_corner'],
                        'base_price' => $range['base_price'],
                        'premium_discount' => $range['plc_amount'],
                        'commission_rate' => $range['commission_rate'],
                        'status' => PlotStatus::Available,
                    ]);
                    $createdCount++;
                }
            }
        });

        $message = $createdCount.' plot(s) added successfully across '.count($preparedRanges).' range(s).';
        if ($skippedCount > 0) {
            $message .= ' '.$skippedCount.' duplicate plot number(s) skipped.';
        }

        $this->recordAudit('PLOTS_BATCH_CREATED', ProjectBlock::class, $block->id, after: [
            'project_id' => $projectValidated['project_id'],
            'block' => $block->name,
            'ranges_count' => count($preparedRanges),
            'created_count' => $createdCount,
            'skipped_count' => $skippedCount,
        ]);

        return redirect()->route('admin.plot-management.report', ['project_id' => $projectValidated['project_id'], 'project_block_id' => $block->id])
            ->with('status', $message);
    }

    public function plotReport(Request $request): View
    {
        $projects = Project::query()->with('blocks')->orderBy('name')->get();
        $plcs = PlcCharge::query()->orderBy('name')->get();

        $projectId = $request->integer('project_id');
        $blockId = $request->integer('project_block_id');
        $plotNo = trim($request->string('plot_no')->toString());
        $statusFilter = $request->string('status')->toString();
        $propertyTypeFilter = trim($request->string('property_type')->toString());

        $selectedBlock = $blockId > 0 ? ProjectBlock::query()->find($blockId) : null;

        if ($selectedBlock !== null) {
            Plot::query()
                ->where('project_id', $selectedBlock->project_id)
                ->whereNull('project_block_id')
                ->where('block_sector', $selectedBlock->name)
                ->update(['project_block_id' => $selectedBlock->id]);
        }

        $plots = Plot::query()
            ->with(['project', 'block', 'plcCharge'])
            ->where('is_subdivided_parent', false)
            ->when($projectId > 0, fn ($q) => $q->where('project_id', $projectId))
            ->when($selectedBlock !== null, fn ($q) => $q->where('project_block_id', $selectedBlock->id))
            ->when($plotNo !== '', fn ($q) => $q->where('plot_number', 'like', '%'.$plotNo.'%'))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($propertyTypeFilter !== '', fn ($q) => $q->where('property_type', $propertyTypeFilter))
            ->orderBy('project_id')
            ->orderBy('block_sector')
            ->orderByPlotNumberNatural()
            ->paginate(25)
            ->withQueryString();

        $propertyTypes = Plot::query()
            ->whereNotNull('property_type')
            ->where('property_type', '!=', '')
            ->distinct()
            ->orderBy('property_type')
            ->pluck('property_type')
            ->merge(['Residential Plot', 'Commercial Plot', 'Corner Plot', 'Semi-Commercial', 'Farmhouse Plot', 'Villa Plot'])
            ->unique()
            ->sort()
            ->values();

        return view('admin.plot-management.report', [
            'projects' => $projects,
            'plcs' => $plcs,
            'plots' => $plots,
            'projectId' => $projectId,
            'blockId' => $blockId,
            'plotNo' => $plotNo,
            'statusFilter' => $statusFilter,
            'propertyTypeFilter' => $propertyTypeFilter,
            'propertyTypes' => $propertyTypes,
            'statuses' => PlotStatus::cases(),
        ]);
    }

    public function updatePlotQuick(Request $request, Plot $plot): RedirectResponse
    {
        $validated = $request->validate([
            'plot_number' => ['required', 'string', 'max:50'],
            'area' => ['required', 'numeric', 'min:50', 'max:1000000'],
            'width_ft' => ['nullable', 'numeric', 'min:1', 'max:5000'],
            'length_ft' => ['nullable', 'numeric', 'min:1', 'max:5000'],
            'property_type' => ['nullable', 'string', 'max:80'],
            'plc_charge_id' => ['nullable', 'integer', 'exists:plc_charges,id'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $duplicateExists = Plot::query()
            ->where('project_id', $plot->project_id)
            ->where('plot_number', trim($validated['plot_number']))
            ->where('id', '!=', $plot->id)
            ->exists();

        if ($duplicateExists) {
            return back()->withErrors(['plot_number' => 'Plot number '.$validated['plot_number'].' already exists in this project.']);
        }

        $validated['plot_number'] = trim($validated['plot_number']);
        $validated['commission_rate'] = isset($validated['commission_rate']) && $validated['commission_rate'] !== ''
            ? round((float) $validated['commission_rate'], 2)
            : null;
        $plot->update($validated);

        return back()->with('status', 'Plot '.$plot->plot_number.' updated.');
    }

    public function plotHoldForm(): View
    {
        ProjectBlock::relinkOrphanPlots();

        $projects = Project::query()
            ->with([
                'blocks',
                'plots' => fn ($q) => $q
                    ->where('status', PlotStatus::Available->value)
                    ->where('is_subdivided_parent', false)
                    ->orderBy('plot_number'),
            ])
            ->orderBy('name')
            ->get();

        return view('admin.plot-management.hold', [
            'projects' => $projects,
        ]);
    }

    public function storePlotHold(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'request_date' => ['required', 'date'],
            'customer_name' => ['required', 'string', 'max:150'],
            'father_husband_name' => ['nullable', 'string', 'max:150'],
            'gender' => ['nullable', 'string', 'in:Male,Female,Other'],
            'address' => ['nullable', 'string', 'max:500'],
            'state' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'pin' => ['nullable', 'string', 'max:20'],
            'mobile' => ['required', 'string', 'max:25'],
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'project_block_id' => ['nullable', 'integer', 'exists:project_blocks,id'],
            'plot_id' => ['required', 'integer', 'exists:plots,id'],
        ]);

        $errorMessage = null;

        DB::transaction(function () use ($validated, $request, &$errorMessage): void {
            $plot = Plot::query()->whereKey($validated['plot_id'])->lockForUpdate()->firstOrFail();

            if ($plot->status !== PlotStatus::Available) {
                $errorMessage = 'Selected plot is not available for hold.';

                return;
            }

            PlotHold::query()->create([
                'plot_id' => $plot->id,
                'project_id' => $validated['project_id'],
                'project_block_id' => $validated['project_block_id'] ?? $plot->project_block_id,
                'request_date' => $validated['request_date'],
                'customer_name' => trim($validated['customer_name']),
                'father_husband_name' => $validated['father_husband_name'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'address' => $validated['address'] ?? null,
                'state' => $validated['state'] ?? null,
                'city' => $validated['city'] ?? null,
                'pin' => $validated['pin'] ?? null,
                'mobile' => trim($validated['mobile']),
                'status' => 'ACTIVE',
                'held_by_user_id' => $request->user()?->id,
            ]);

            $plot->update([
                'status' => PlotStatus::Held,
                'hold_expires_at' => now()->addDays(7),
            ]);
        });

        if ($errorMessage !== null) {
            return back()->withInput()->withErrors(['plot_id' => $errorMessage]);
        }

        return redirect()->route('admin.plot-management.hold-report')->with('status', 'Plot placed on hold successfully.');
    }

    public function plotHoldReport(Request $request): View
    {
        $projects = Project::query()->orderBy('name')->get();
        $projectId = $request->integer('project_id');
        $statusFilter = $request->string('status')->toString();
        $search = trim($request->string('search')->toString());

        $holds = PlotHold::query()
            ->with(['project', 'block', 'plot', 'heldBy'])
            ->when($projectId > 0, fn ($q) => $q->where('project_id', $projectId))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.$search.'%';
                $query->where(function ($q) use ($term): void {
                    $q->where('customer_name', 'like', $term)
                        ->orWhere('mobile', 'like', $term)
                        ->orWhereHas('plot', fn ($pq) => $pq->where('plot_number', 'like', $term));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.plot-management.hold-report', [
            'projects' => $projects,
            'holds' => $holds,
            'projectId' => $projectId,
            'statusFilter' => $statusFilter,
            'search' => $search,
        ]);
    }

    public function releaseHold(PlotHold $plotHold): RedirectResponse
    {
        DB::transaction(function () use ($plotHold): void {
            $plotHold->update(['status' => 'RELEASED']);

            $plot = $plotHold->plot()->lockForUpdate()->first();
            if ($plot !== null && $plot->status === PlotStatus::Held) {
                $plot->update([
                    'status' => PlotStatus::Available,
                    'hold_expires_at' => null,
                ]);
            }
        });

        return back()->with('status', 'Plot hold released and plot marked Available.');
    }

    public function projectLayoutIndex(): View
    {
        $projects = Project::query()
            ->withCount(['plots', 'blocks'])
            ->latest()
            ->get();

        return view('admin.plot-management.layout', [
            'projects' => $projects,
        ]);
    }

    public function storeProjectLayout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'layout_image' => ['required', 'image', 'max:5120'],
        ]);

        $project = Project::query()->findOrFail($validated['project_id']);
        $storedPath = Storage::disk('local')->putFile('cms', $request->file('layout_image'));
        $project->update([
            'cover_image_path' => 'cms-asset/'.basename((string) $storedPath),
        ]);

        return redirect()->route('admin.plot-management.layout')->with('status', 'Project layout image updated.');
    }

    public function plotAvailability(Request $request): View
    {
        $projects = Project::query()->with('blocks')->orderBy('name')->get();
        $selectedProjectId = $request->integer('project_id');
        if ($selectedProjectId === 0 && $projects->isNotEmpty()) {
            $selectedProjectId = $projects->first()->id;
        }
        $selectedBlockId = $request->integer('project_block_id');

        $selectedProject = $selectedProjectId > 0
            ? $projects->firstWhere('id', $selectedProjectId)
            : null;

        $selectedBlock = $selectedBlockId > 0 ? ProjectBlock::query()->find($selectedBlockId) : null;
        if ($selectedBlock !== null) {
            Plot::query()
                ->where('project_id', $selectedBlock->project_id)
                ->whereNull('project_block_id')
                ->where('block_sector', $selectedBlock->name)
                ->update(['project_block_id' => $selectedBlock->id]);
        }

        $plots = collect();
        if ($selectedProject !== null) {
            $plots = Plot::query()
                ->with([
                    'block',
                    'plcCharge',
                    'plotHolds' => fn ($q) => $q->where('status', 'ACTIVE')->latest(),
                    'bookings' => fn ($q) => $q->with('lead')->latest(),
                ])
                ->where('project_id', $selectedProject->id)
                ->where('is_subdivided_parent', false)
                ->when($selectedBlock !== null, fn ($q) => $q->where('project_block_id', $selectedBlock->id))
                ->orderBy('block_sector')
                ->orderByPlotNumberNatural()
                ->get();
        }

        return view('admin.plot-management.availability', [
            'projects' => $projects,
            'selectedProject' => $selectedProject,
            'selectedProjectId' => $selectedProjectId,
            'selectedBlockId' => $selectedBlockId,
            'plots' => $plots,
        ]);
    }
}
