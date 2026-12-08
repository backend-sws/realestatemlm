<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PlotStatus;
use App\Models\PlcCharge;
use App\Models\Plot;
use App\Models\PlotHold;
use App\Models\Project;
use App\Models\ProjectBlock;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoWorkspaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlotManagementFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_complete_plot_management_workflow(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        // 1. Add PLC
        $this->actingAs($superAdmin)->post(route('admin.plot-management.plc.store'), [
            'name' => 'corner',
            'amount' => '10.00',
            'charge_type' => 'PERCENTAGE',
        ])->assertRedirect(route('admin.plot-management.plc'));

        $plc = PlcCharge::query()->where('name', 'CORNER')->firstOrFail();
        $this->actingAs($superAdmin)->get(route('admin.plot-management.plc'))
            ->assertOk()
            ->assertSee('CORNER')
            ->assertSee('10.00');

        // 2. Add Project
        $this->actingAs($superAdmin)->post(route('admin.plot-management.projects.store'), [
            'name' => 'Keshwana Plotting',
            'location' => 'Keshwana Highway',
            'city' => 'Jaipur',
        ])->assertRedirect(route('admin.plot-management.projects'));

        $project = Project::query()->where('name', 'Keshwana Plotting')->firstOrFail();
        $this->assertSame('Jaipur', $project->city);

        // 3. Add Block
        $this->actingAs($superAdmin)->post(route('admin.plot-management.blocks.store'), [
            'project_id' => $project->id,
            'name' => 'A',
        ])->assertRedirect(route('admin.plot-management.blocks'));

        $block = ProjectBlock::query()
            ->where('project_id', $project->id)
            ->where('name', 'A')
            ->firstOrFail();

        // 4. Bulk Add Plots (1 to 3)
        $this->actingAs($superAdmin)->post(route('admin.plot-management.plots.store'), [
            'project_id' => $project->id,
            'project_block_id' => $block->id,
            'property_type' => 'Residential Plot',
            'plot_no_from' => 1,
            'plot_no_to' => 3,
            'area' => 1500,
            'facing' => 'East',
            'width_ft' => 30,
            'length_ft' => 50,
            'plc_charge_id' => $plc->id,
            'rate_per_sqft' => 1200,
        ])->assertRedirect(route('admin.plot-management.report', [
            'project_id' => $project->id,
            'project_block_id' => $block->id,
        ]));

        $this->assertSame(3, Plot::query()->where('project_id', $project->id)->count());
        $plotOne = Plot::query()->where('project_id', $project->id)->where('plot_number', 'A-1')->firstOrFail();

        // 5. Plot Report
        $this->actingAs($superAdmin)->get(route('admin.plot-management.report', ['project_id' => $project->id]))
            ->assertOk()
            ->assertSee('A-1')
            ->assertSee('A-2')
            ->assertSee('A-3');

        // 6. Plot Hold & Release
        $this->actingAs($superAdmin)->post(route('admin.plot-management.hold.store'), [
            'request_date' => now()->toDateString(),
            'customer_name' => 'Yogesh Kumar Yadav',
            'father_husband_name' => 'Ramesh Yadav',
            'gender' => 'Male',
            'address' => 'Sector 4, Main Road',
            'state' => 'Uttar Pradesh',
            'city' => 'Lucknow',
            'pin' => '226001',
            'mobile' => '9876543210',
            'project_id' => $project->id,
            'project_block_id' => $block->id,
            'plot_id' => $plotOne->id,
        ])->assertRedirect(route('admin.plot-management.hold-report'));

        $this->assertSame(PlotStatus::Held, $plotOne->fresh()->status);

        // 7. Plot Availability shows plots & holder name
        $this->actingAs($superAdmin)->get(route('admin.plot-management.availability', ['project_id' => $project->id]))
            ->assertOk()
            ->assertSee('Keshwana Plotting')
            ->assertSee('A-1')
            ->assertSee('30X50')
            ->assertSee('CORNER')
            ->assertSee('Yogesh Kumar Yadav');

        // Release Hold restores Available status
        $hold = PlotHold::query()->where('plot_id', $plotOne->id)->firstOrFail();
        $this->actingAs($superAdmin)->patch(route('admin.plot-management.hold.release', $hold))
            ->assertRedirect();
        $this->assertSame(PlotStatus::Available, $plotOne->fresh()->status);
    }

    public function test_plot_availability_renders_cleanly_when_bookings_exist(): void
    {
        $this->seed(DemoWorkspaceSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(route('admin.plot-management.availability'))
            ->assertOk()
            ->assertSee('Plot Availability');
    }
}
