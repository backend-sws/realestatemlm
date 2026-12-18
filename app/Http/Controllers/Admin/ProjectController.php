<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PlotStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePlotRequest;
use App\Http\Requests\Admin\StoreProjectRequest;
use App\Models\Associate;
use App\Models\LandParcel;
use App\Models\Plot;
use App\Models\Project;
use App\Services\PlotInventoryService;
use App\Services\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
        $data = $request->validated();

        if ($request->hasFile('cover_image_file')) {
            $storedPath = Storage::disk('local')->putFile('cms', $request->file('cover_image_file'));
            $data['cover_image_path'] = 'cms-asset/'.basename((string) $storedPath);
        }

        $result = $this->projectService->createProject($request->user(), $data);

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
            'description' => ['nullable', 'string', 'max:1000'],
            'is_featured_on_landing' => ['nullable', 'boolean'],
            'cover_image_file' => ['nullable', 'image', 'max:4096'],
        ]);

        if ($request->hasFile('cover_image_file')) {
            $storedPath = Storage::disk('local')->putFile('cms', $request->file('cover_image_file'));
            $validated['cover_image_path'] = 'cms-asset/'.basename((string) $storedPath);
        }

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
            ->with(['holder.user', 'priceHistories', 'landParcel', 'parentPlot'])
            ->when($search !== '', fn ($q) => $q->where('plot_number', 'like', '%'.trim($search).'%'))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->orderBy('plot_number')
            ->paginate(15)
            ->withQueryString();

        $parcels = $project->landParcels()->with(['plots.holder.user', 'plots.parentPlot'])->get();
        $layoutPlots = $project->plots()
            ->with(['landParcel', 'parentPlot', 'holder.user', 'priceHistories'])
            ->orderBy('block_sector')
            ->orderBy('plot_number')
            ->get();

        $associates = Associate::query()->with('user')->where('status', 'ACTIVE')->get();

        return view('admin.projects.show', [
            'project' => $project,
            'plots' => $plots,
            'parcels' => $parcels,
            'layoutPlots' => $layoutPlots,
            'associates' => $associates,
            'plotStatuses' => PlotStatus::cases(),
            'search' => $search,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function storeParcel(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'parcel_code' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'survey_number' => ['nullable', 'string', 'max:100'],
            'total_area' => ['required', 'numeric', 'min:10'],
            'road_common_area' => ['nullable', 'numeric', 'min:0'],
            'width_ft' => ['nullable', 'numeric', 'min:1'],
            'length_ft' => ['nullable', 'numeric', 'min:1'],
            'unit' => ['required', 'string', 'max:24'],
            'default_rate_per_unit' => ['nullable', 'numeric', 'min:1'],
            'facing_default' => ['nullable', 'string', 'max:32'],
            'front_road_name' => ['nullable', 'string', 'max:100'],
            'front_road_width_ft' => ['nullable', 'numeric', 'min:1'],
            'north_boundary' => ['nullable', 'string', 'max:100'],
            'east_boundary' => ['nullable', 'string', 'max:100'],
            'south_boundary' => ['nullable', 'string', 'max:100'],
            'west_boundary' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->plotService->createLandParcel($request->user(), $project, $validated);

        return $this->respondWithResult($request, $result, 'admin.projects.show', ['project' => $project->id]);
    }

    public function subdivideParcel(Request $request, LandParcel $parcel): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'string', 'in:UNIFORM,CUSTOM'],
            'prefix' => ['nullable', 'string', 'max:20'],
            'start_number' => ['nullable', 'integer', 'min:1'],
            'count' => ['nullable', 'integer', 'min:1', 'max:100'],
            'block_sector' => ['nullable', 'string', 'max:32'],
            'area' => ['nullable', 'numeric', 'min:1'],
            'width_ft' => ['nullable', 'numeric', 'min:1'],
            'length_ft' => ['nullable', 'numeric', 'min:1'],
            'rate_per_unit' => ['nullable', 'numeric', 'min:1'],
            'base_price' => ['nullable', 'numeric', 'min:1'],
            'facing' => ['nullable', 'string', 'max:32'],
            'mark_edges_corner' => ['nullable', 'boolean'],
            'front_road_width_ft' => ['nullable', 'numeric', 'min:1'],
            'side_road_width_ft' => ['nullable', 'numeric', 'min:1'],
            'pieces' => ['nullable', 'array', 'min:1', 'max:100'],
            'pieces.*.plot_number' => ['required_with:pieces', 'string', 'max:32'],
            'pieces.*.area' => ['required_with:pieces', 'numeric', 'min:1'],
            'pieces.*.width_ft' => ['nullable', 'numeric', 'min:1'],
            'pieces.*.length_ft' => ['nullable', 'numeric', 'min:1'],
            'pieces.*.facing' => ['nullable', 'string', 'max:32'],
            'pieces.*.is_corner' => ['nullable', 'boolean'],
            'pieces.*.front_road_width_ft' => ['nullable', 'numeric', 'min:1'],
            'pieces.*.side_road_width_ft' => ['nullable', 'numeric', 'min:1'],
            'pieces.*.base_price' => ['required_with:pieces', 'numeric', 'min:1'],
        ]);

        $result = $this->plotService->subdivideLandParcel($request->user(), $parcel, $validated);

        return $this->respondWithResult($request, $result, 'admin.projects.show', ['project' => $parcel->project_id]);
    }

    public function splitPlot(Request $request, Plot $plot): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'internal_road_area' => ['nullable', 'numeric', 'min:0'],
            'pieces' => ['required', 'array', 'min:2', 'max:12'],
            'pieces.*.plot_number' => ['required', 'string', 'max:32'],
            'pieces.*.area' => ['required', 'numeric', 'min:1'],
            'pieces.*.width_ft' => ['nullable', 'numeric', 'min:1'],
            'pieces.*.length_ft' => ['nullable', 'numeric', 'min:1'],
            'pieces.*.facing' => ['nullable', 'string', 'max:32'],
            'pieces.*.is_corner' => ['nullable', 'boolean'],
            'pieces.*.front_road_width_ft' => ['nullable', 'numeric', 'min:1'],
            'pieces.*.side_road_width_ft' => ['nullable', 'numeric', 'min:1'],
            'pieces.*.base_price' => ['required', 'numeric', 'min:1'],
        ]);

        $result = $this->plotService->splitPlot(
            $request->user(),
            $plot,
            $validated['pieces'],
            $validated['reason'],
            (float) ($validated['internal_road_area'] ?? 0),
        );

        return $this->respondWithResult($request, $result, 'admin.projects.show', ['project' => $plot->project_id]);
    }

    public function destroyPlot(Request $request, Plot $plot): RedirectResponse
    {
        $result = $this->plotService->deletePlot($request->user(), $plot);

        return $this->respondWithResult($request, $result, 'admin.plot-management.report');
    }

    public function storePlot(StorePlotRequest $request, Project $project): RedirectResponse
    {
        $result = $this->plotService->createPlot($request->user(), $project, $request->validated());

        return $this->respondWithResult($request, $result, 'admin.projects.show', ['project' => $project->id]);
    }

    public function updatePlot(Request $request, Plot $plot): RedirectResponse
    {
        $validated = $request->validate([
            'plot_number' => [
                'sometimes',
                'required',
                'string',
                'max:32',
                Rule::unique('plots', 'plot_number')->where('project_id', $plot->project_id)->ignore($plot->id),
            ],
            'block_sector' => ['nullable', 'string', 'max:32'],
            'area' => ['required', 'numeric', 'min:1'],
            'unit' => ['required', 'string', 'max:24'],
            'width_ft' => ['nullable', 'numeric', 'min:1'],
            'length_ft' => ['nullable', 'numeric', 'min:1'],
            'facing' => ['nullable', 'string', 'max:32'],
            'is_corner' => ['nullable', 'boolean'],
            'front_road_width_ft' => ['nullable', 'numeric', 'min:1'],
            'side_road_width_ft' => ['nullable', 'numeric', 'min:1'],
            'base_price' => ['required', 'numeric', 'min:1'],
            'premium_discount' => ['nullable', 'numeric'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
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

    public function uploadDocument(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:120'],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $result = $this->projectService->addDocument(
            $request->user(),
            $project,
            $validated['title'],
            $request->file('document'),
        );

        return $this->respondWithResult($request, $result, 'admin.projects.show', ['project' => $project->id, 'tab' => 'map']);
    }
}
