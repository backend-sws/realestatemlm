<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PlotStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePlotRequest;
use App\Http\Requests\Admin\StoreProjectRequest;
use App\Models\Associate;
use App\Models\Plot;
use App\Models\Project;
use App\Services\PlotInventoryService;
use App\Services\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectService $projectService,
        private readonly PlotInventoryService $plotService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();
        $statusFilter = $request->string('status')->toString();
        $reraFilter = $request->string('rera_status')->toString();

        $projects = Project::query()
            ->withCount([
                'plots',
                'plots as available_plots_count' => fn ($q) => $q->where('status', PlotStatus::Available->value),
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.trim($search).'%';
                $query->where(function ($q) use ($term): void {
                    $q->where('project_code', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhere('location', 'like', $term);
                });
            })
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($reraFilter !== '', fn ($q) => $q->where('rera_status', $reraFilter))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.projects.index', [
            'projects' => $projects,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'reraFilter' => $reraFilter,
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $result = $this->projectService->createProject($request->user(), $request->validated());

        return $this->respondWithResult($request, $result, 'admin.projects.index');
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'promoter_name' => ['nullable', 'string', 'max:150'],
            'location' => ['required', 'string', 'max:200'],
            'map_pin' => ['nullable', 'string', 'max:255'],
            'rera_number' => ['nullable', 'string', 'max:100'],
            'rera_status' => ['required', 'string', 'in:PENDING_REVIEW,REGISTERED,EXEMPT_VERIFIED'],
            'status' => ['required', 'string', 'in:ACTIVE,UPCOMING,COMPLETED,INACTIVE'],
            'is_featured_on_landing' => ['nullable', 'boolean'],
        ]);

        $result = $this->projectService->updateProject($request->user(), $project, $validated);

        return $this->respondWithResult($request, $result, 'admin.projects.index');
    }

    public function toggleFeatured(Request $request, Project $project): RedirectResponse
    {
        $result = $this->projectService->toggleFeatured($request->user(), $project);

        return $this->respondWithResult($request, $result, 'admin.projects.index');
    }

    public function show(Request $request, Project $project): View
    {
        $search = $request->string('search')->toString();
        $statusFilter = $request->string('status')->toString();

        $plots = $project->plots()
            ->with(['holder.user', 'priceHistories'])
            ->when($search !== '', fn ($q) => $q->where('plot_number', 'like', '%'.trim($search).'%'))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->orderBy('plot_number')
            ->paginate(15)
            ->withQueryString();

        $associates = Associate::query()->with('user')->where('status', 'ACTIVE')->get();

        return view('admin.projects.show', [
            'project' => $project,
            'plots' => $plots,
            'associates' => $associates,
            'plotStatuses' => PlotStatus::cases(),
            'search' => $search,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function storePlot(StorePlotRequest $request, Project $project): RedirectResponse
    {
        $result = $this->plotService->createPlot($request->user(), $project, $request->validated());

        return $this->respondWithResult($request, $result, 'admin.projects.show', ['project' => $project->id]);
    }

    public function updatePlot(Request $request, Plot $plot): RedirectResponse
    {
        $validated = $request->validate([
            'area' => ['required', 'numeric', 'min:1'],
            'unit' => ['required', 'string', 'max:24'],
            'facing' => ['nullable', 'string', 'max:32'],
            'base_price' => ['required', 'numeric', 'min:1'],
            'premium_discount' => ['nullable', 'numeric'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $result = $this->plotService->updatePlot($request->user(), $plot, $validated);

        return $this->respondWithResult($request, $result, 'admin.projects.show', ['project' => $plot->project_id]);
    }

    public function updatePlotPrice(Request $request, Plot $plot): RedirectResponse
    {
        $validated = $request->validate([
            'base_price' => ['required', 'numeric', 'min:1'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $result = $this->plotService->updatePrice($request->user(), $plot, (float) $validated['base_price'], $validated['reason']);

        return $this->respondWithResult($request, $result, 'admin.projects.show', ['project' => $plot->project_id]);
    }

    public function holdPlot(Request $request, Plot $plot): RedirectResponse
    {
        $validated = $request->validate([
            'associate_id' => ['required', 'integer', 'exists:associates,id'],
            'hours' => ['nullable', 'integer', 'min:1', 'max:168'],
        ]);

        $result = $this->plotService->holdPlot($request->user(), $plot, (int) $validated['associate_id'], (int) ($validated['hours'] ?? 48));

        return $this->respondWithResult($request, $result, 'admin.projects.show', ['project' => $plot->project_id]);
    }

    public function changePlotStatus(Request $request, Plot $plot): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(PlotStatus::class)],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $result = $this->plotService->changeStatus($request->user(), $plot, PlotStatus::from($validated['status']), $validated['reason']);

        return $this->respondWithResult($request, $result, 'admin.projects.show', ['project' => $plot->project_id]);
    }
}
