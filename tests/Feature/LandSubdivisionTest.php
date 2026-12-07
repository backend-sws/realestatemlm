<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PlotStatus;
use App\Models\LandParcel;
use App\Models\Plot;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandSubdivisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_land_parcel_creation_and_uniform_subdivision_with_capacity_guard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::query()->where('email', 'projects@realestatemlm.test')->firstOrFail();

        $project = Project::query()->create([
            'project_code' => 'PRJ-LAND',
            'name' => 'Grand Township Sector 1',
            'location' => 'Ring Road East',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
        ]);

        // 1. Register 12,000 sq.ft Master Land Parcel with 2,000 sq.ft road reserve (10,000 sq.ft net sellable)
        $this->actingAs($manager)->post("/admin/projects/{$project->id}/parcels", [
            'parcel_code' => 'SEC-A',
            'name' => 'Sector A Highway Front',
            'survey_number' => 'Khasra 421',
            'total_area' => 12000,
            'road_common_area' => 2000,
            'unit' => 'sq.ft',
            'default_rate_per_unit' => 1500,
            'facing_default' => 'East',
        ])->assertRedirect(route('admin.projects.show', $project));

        $parcel = LandParcel::query()->where('project_id', $project->id)->where('parcel_code', 'SEC-A')->firstOrFail();
        $this->assertSame(10000.0, $parcel->netSellableCapacity());
        $this->assertSame(10000.0, $parcel->remainingArea());

        // 2. Break Mother Land into 4 plots of 1,200 sq.ft (30x40) = 4,800 sq.ft used, 5,200 sq.ft left
        $this->actingAs($manager)->post("/admin/parcels/{$parcel->id}/subdivide", [
            'mode' => 'UNIFORM',
            'prefix' => 'A-',
            'start_number' => 101,
            'count' => 4,
            'width_ft' => 30,
            'length_ft' => 40,
            'area' => 1200,
            'rate_per_unit' => 1500,
            'facing' => 'East',
            'mark_edges_corner' => '1',
        ])->assertRedirect(route('admin.projects.show', $project));

        $this->assertSame(4, $parcel->sellablePlots()->count());
        $this->assertSame(4800.0, $parcel->allocatedPlotArea());
        $this->assertSame(5200.0, $parcel->remainingArea());

        $firstPlot = Plot::query()->where('project_id', $project->id)->where('plot_number', 'A-101')->firstOrFail();
        $this->assertTrue($firstPlot->is_corner);
        $this->assertSame(1800000.0, (float) $firstPlot->base_price);

        // 3. Attempting to carve more than 5,200 sq.ft remaining must fail cleanly
        $this->actingAs($manager)->post("/admin/parcels/{$parcel->id}/subdivide", [
            'mode' => 'UNIFORM',
            'prefix' => 'A-',
            'start_number' => 105,
            'count' => 5,
            'area' => 1200,
            'rate_per_unit' => 1500,
        ])->assertSessionHasErrors('business_rule');

        // 4. Visual Site Map shows Sector A, A-101..A-104 tiles, and remaining unallocated land
        $this->actingAs($manager)->get("/admin/projects/{$project->id}")
            ->assertOk()
            ->assertSee('Interactive Visual Site Layout')
            ->assertSee('SEC-A')
            ->assertSee('A-101')
            ->assertSee('A-104')
            ->assertSee('5,200 sq.ft');
    }

    public function test_custom_parcel_subdivision_and_splitting_existing_large_plot(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::query()->where('email', 'projects@realestatemlm.test')->firstOrFail();

        $project = Project::query()->create([
            'project_code' => 'PRJ-SPLIT',
            'name' => 'Palm Enclave',
            'location' => 'North Corridor',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
        ]);

        $parcel = LandParcel::query()->create([
            'project_id' => $project->id,
            'parcel_code' => 'BLK-B',
            'name' => 'Block B Mixed Plots',
            'total_area' => 6000,
            'road_common_area' => 1000,
            'unit' => 'sq.ft',
            'created_by' => $manager->id,
        ]);

        // Custom variable plot breakdown from Master Parcel
        $this->actingAs($manager)->post("/admin/parcels/{$parcel->id}/subdivide", [
            'mode' => 'CUSTOM',
            'pieces' => [
                ['plot_number' => 'B-101', 'area' => 2400, 'facing' => 'North', 'base_price' => 3600000, 'is_corner' => '1'],
                ['plot_number' => 'B-102', 'area' => 1600, 'facing' => 'East', 'base_price' => 2200000],
            ],
        ])->assertRedirect(route('admin.projects.show', $project));

        $largePlot = Plot::query()->where('project_id', $project->id)->where('plot_number', 'B-101')->firstOrFail();
        $this->assertSame(1000.0, $parcel->fresh()->remainingArea());

        // Split oversized 2,400 sq.ft plot B-101 into 2 smaller plots (1,200 + 1,200)
        $this->actingAs($manager)->post("/admin/plots/{$largePlot->id}/split", [
            'reason' => 'Buyer demand for smaller 1200 sq.ft residential plots',
            'pieces' => [
                ['plot_number' => 'B-101A', 'area' => 1200, 'facing' => 'North', 'base_price' => 1850000, 'is_corner' => '1'],
                ['plot_number' => 'B-101B', 'area' => 1200, 'facing' => 'North', 'base_price' => 1800000],
            ],
        ])->assertRedirect(route('admin.projects.show', $project));

        $freshParent = $largePlot->fresh();
        $this->assertTrue($freshParent->is_subdivided_parent);
        $this->assertSame(PlotStatus::Blocked, $freshParent->status);

        $childA = Plot::query()->where('project_id', $project->id)->where('plot_number', 'B-101A')->firstOrFail();
        $childB = Plot::query()->where('project_id', $project->id)->where('plot_number', 'B-101B')->firstOrFail();
        $this->assertSame($freshParent->id, $childA->parent_plot_id);
        $this->assertSame($parcel->id, $childB->land_parcel_id);
        $this->assertSame(PlotStatus::Available, $childA->status);

        // Parcel allocated area remains accurate (2,400 parent replaced by 1,200+1,200 + 1,600 = 4,000, leaving 1,000)
        $this->assertSame(4000.0, $parcel->fresh()->allocatedPlotArea());
        $this->assertSame(1000.0, $parcel->fresh()->remainingArea());

        // Splitting an already subdivided parent plot must be blocked
        $this->actingAs($manager)->post("/admin/plots/{$freshParent->id}/split", [
            'reason' => 'Duplicate split attempt',
            'pieces' => [
                ['plot_number' => 'B-101C', 'area' => 600, 'base_price' => 900000],
                ['plot_number' => 'B-101D', 'area' => 600, 'base_price' => 900000],
            ],
        ])->assertSessionHasErrors('business_rule');
    }

    public function test_cad_compass_roads_boundaries_and_internal_road_split_work_end_to_end(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::query()->where('email', 'projects@realestatemlm.test')->firstOrFail();

        $project = Project::query()->create([
            'project_code' => 'PRJ-CAD',
            'name' => 'Compass CAD Enclave',
            'location' => 'East Expressway',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
        ]);

        $this->actingAs($manager)->post("/admin/projects/{$project->id}/parcels", [
            'parcel_code' => 'CAD-1',
            'name' => 'Highway Commercial Front',
            'total_area' => 5000,
            'road_common_area' => 500,
            'width_ft' => 100,
            'length_ft' => 50,
            'unit' => 'sq.ft',
            'default_rate_per_unit' => 2000,
            'facing_default' => 'North',
            'front_road_name' => 'NH-31 Link Road',
            'front_road_width_ft' => 60,
            'north_boundary' => '60 ft NH-31 Highway',
            'east_boundary' => 'Central Green Park',
            'south_boundary' => '30 ft Internal Lane',
            'west_boundary' => 'Sector B Plots',
        ])->assertRedirect(route('admin.projects.show', $project));

        $parcel = LandParcel::query()->where('parcel_code', 'CAD-1')->firstOrFail();

        $this->actingAs($manager)->post("/admin/projects/{$project->id}/plots", [
            'land_parcel_id' => $parcel->id,
            'plot_number' => 'C-100',
            'area' => 2000,
            'width_ft' => 50,
            'length_ft' => 40,
            'unit' => 'sq.ft',
            'facing' => 'North',
            'front_road_width_ft' => 60,
            'base_price' => 4000000,
        ])->assertRedirect(route('admin.projects.show', $project));

        $plot = Plot::query()->where('plot_number', 'C-100')->firstOrFail();

        // Reject split when child area + internal road exceeds parent area
        $this->actingAs($manager)->post("/admin/plots/{$plot->id}/split", [
            'reason' => 'Too large with road',
            'internal_road_area' => 600,
            'pieces' => [
                ['plot_number' => 'C-100A', 'area' => 800, 'base_price' => 1600000],
                ['plot_number' => 'C-100B', 'area' => 800, 'base_price' => 1600000],
            ],
        ])->assertSessionHasErrors('business_rule');

        // Split 2,000 sq.ft plot into two 800 sq.ft (20x40 ft) plots + 400 sq.ft internal access lane
        $this->actingAs($manager)->post("/admin/plots/{$plot->id}/split", [
            'reason' => 'Carved 2 residential plots with 10ft internal access road',
            'internal_road_area' => 400,
            'pieces' => [
                [
                    'plot_number' => 'C-100A',
                    'width_ft' => 20,
                    'length_ft' => 40,
                    'area' => 800,
                    'facing' => 'North-East',
                    'front_road_width_ft' => 60,
                    'side_road_width_ft' => 10,
                    'is_corner' => '1',
                    'base_price' => 1700000,
                ],
                [
                    'plot_number' => 'C-100B',
                    'width_ft' => 20,
                    'length_ft' => 40,
                    'area' => 800,
                    'facing' => 'North',
                    'front_road_width_ft' => 60,
                    'base_price' => 1600000,
                ],
            ],
        ])->assertRedirect(route('admin.projects.show', $project));

        $childA = Plot::query()->where('plot_number', 'C-100A')->firstOrFail();
        $this->assertSame(20.0, (float) $childA->width_ft);
        $this->assertSame(40.0, (float) $childA->length_ft);
        $this->assertSame(60.0, (float) $childA->front_road_width_ft);
        $this->assertSame(10.0, (float) $childA->side_road_width_ft);

        $this->actingAs($manager)->get("/admin/projects/{$project->id}?tab=map")
            ->assertOk()
            ->assertSee('Filter by Compass Facing')
            ->assertSee('2D Architectural Plot Cutter Workbench')
            ->assertSee('60 ft NH-31 Highway')
            ->assertSee('20 ft W')
            ->assertSee('20 ft × 40 ft')
            ->assertSee('60 ft Road');
    }
}
